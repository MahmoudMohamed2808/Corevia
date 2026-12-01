<?php

namespace App\Services\Staff;

use App\Enums\AvailabilityStatus;
use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Events\EmployeeHired;
use App\Events\EmployeeTerminated;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\TechnicianProfile;
use App\Models\TenantMembership;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Support\Facades\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EmployeeService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    /**
     * @param  array{employee_code: string, first_name: string, last_name: string, employment_type: EmploymentType, branch_id: int, hire_date?: CarbonImmutable|string|null, is_primary?: bool, tenant_membership_id?: int|null, manager_employee_id?: int|null, job_title?: string|null, display_name?: string|null, notes?: string|null}  $data
     */
    public function hire(array $data): Employee
    {
        $tenantId = $this->requireTenantId();

        /** @var Branch $branch */
        $branch = Branch::query()->findOrFail($data['branch_id']);
        $this->assertSameTenant($branch->tenant_id, $tenantId);

        $hireDate = $this->toDateString($data['hire_date'] ?? $this->clock->today());

        return DB::transaction(function () use ($data, $tenantId, $branch, $hireDate): Employee {
            if (Employee::query()->where('employee_code', $data['employee_code'])->exists()) {
                throw new ValidationFailedException("Employee code already in use: {$data['employee_code']}");
            }

            /** @var Employee $employee */
            $employee = Employee::query()->create([
                'employee_code' => $data['employee_code'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'display_name' => $data['display_name'] ?? null,
                'job_title' => $data['job_title'] ?? null,
                'employment_type' => $data['employment_type'],
                'hire_date' => $hireDate,
                'tenant_membership_id' => $data['tenant_membership_id'] ?? null,
                'manager_employee_id' => $data['manager_employee_id'] ?? null,
                'status' => EmployeeStatus::Active,
                'notes' => $data['notes'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            $employee->branches()->attach($branch->id, [
                'tenant_id' => $tenantId,
                'is_primary' => $data['is_primary'] ?? true,
                'effective_from' => $hireDate,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new EmployeeHired($employee)));

            return $employee;
        });
    }

    public function terminate(
        Employee $employee,
        ?CarbonImmutable $terminationDate = null,
        ?string $reason = null,
    ): Employee {
        $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $this->tenants->tenantId());

        return DB::transaction(function () use ($employee, $terminationDate, $reason): Employee {
            $employee->termination_date = $this->toDateString($terminationDate ?? $this->clock->today());

            if ($reason !== null && $reason !== '') {
                $employee->notes = trim(($employee->notes ?? '')."\n".'Termination: '.$reason);
            }

            $employee->transitionTo(EmployeeStatus::Terminated);

            DB::afterCommit(fn (): mixed => event(new EmployeeTerminated($employee)));

            return $employee;
        });
    }

    public function transferBranch(
        Employee $employee,
        Branch $branch,
        CarbonImmutable $effectiveFrom,
        ?TenantMembership $assignedBy = null,
    ): Employee {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $tenantId);
        $this->assertSameTenant($branch->tenant_id, $tenantId);

        $effectiveDate = $effectiveFrom->toDateString();
        $dayBefore = $effectiveFrom->subDay()->toDateString();

        return DB::transaction(function () use ($employee, $branch, $assignedBy, $effectiveDate, $dayBefore, $tenantId): Employee {
            $openAssignment = DB::table('employee_branch_assignments')
                ->where('tenant_id', $tenantId)
                ->where('employee_id', $employee->id)
                ->whereNull('effective_until')
                ->orderByDesc('effective_from')
                ->first();

            if ($openAssignment !== null && $openAssignment->effective_from >= $effectiveDate) {
                throw new ValidationFailedException('The transfer date must be after the current assignment start.');
            }

            if ($openAssignment !== null) {
                DB::table('employee_branch_assignments')
                    ->where('id', $openAssignment->id)
                    ->update(['effective_until' => $dayBefore]);

                Audit::record('employee.branch_transfer_ended', $employee, [
                    'branch_id' => $openAssignment->branch_id,
                    'effective_until' => null,
                ], [
                    'branch_id' => $openAssignment->branch_id,
                    'effective_until' => $dayBefore,
                ]);
            }

            DB::table('employee_branch_assignments')->insert([
                'tenant_id' => $tenantId,
                'employee_id' => $employee->id,
                'branch_id' => $branch->id,
                'is_primary' => true,
                'effective_from' => $effectiveDate,
                'assigned_by_membership_id' => $assignedBy?->id,
                'created_at' => $this->clock->now(),
            ]);

            Audit::record('employee.branch_transferred', $employee, [
                'branch_id' => $openAssignment?->branch_id,
            ], ['branch_id' => $branch->id]);

            return $employee;
        });
    }

    public function promoteToTechnician(
        Employee $employee,
        ?string $technicianCode = null,
        ?int $maxOpenJobs = null,
    ): TechnicianProfile {
        $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $this->tenants->tenantId());

        return DB::transaction(function () use ($employee, $technicianCode, $maxOpenJobs): TechnicianProfile {
            if ($employee->status !== EmployeeStatus::Active) {
                throw new ValidationFailedException('Only an active employee can be promoted to technician.');
            }

            if (TechnicianProfile::query()->withTrashed()->where('employee_id', $employee->id)->exists()) {
                throw new DuplicateOperationException('This employee already has a technician profile.');
            }

            /** @var TechnicianProfile $profile */
            $profile = $employee->technicianProfile()->create([
                'technician_code' => $technicianCode ?? 'TECH-'.Str::upper($employee->employee_code),
                'availability_status' => AvailabilityStatus::Available,
                'can_receive_assignments' => true,
                'max_open_jobs' => $maxOpenJobs ?? 5,
                'created_at' => $this->clock->now(),
            ]);

            return $profile;
        });
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for staff operations.');
    }

    private function assertSameTenant(?int $tenantId, ?int $expected): void
    {
        if ($tenantId !== null && $expected !== null && $tenantId !== $expected) {
            throw new TenantMismatchException('The related record belongs to another tenant.');
        }
    }

    private function toDateString(CarbonImmutable|string $value): string
    {
        return $value instanceof CarbonImmutable ? $value->toDateString() : $value;
    }
}
