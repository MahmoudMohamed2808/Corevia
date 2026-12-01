<?php

namespace App\Services\Attendance;

use App\Exceptions\Domain\ValidationFailedException;
use App\Models\AttendancePolicy;
use App\Models\AttendancePolicyAssignment;
use App\Models\Employee;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class AttendancePolicyResolver
{
    public function __construct(protected TenantManager $tenants) {}

    public function resolve(Employee $employee, CarbonImmutable $date): AttendancePolicy
    {
        $chain = $this->priorityChain($employee, $date);

        foreach ($chain as $assignment) {
            if ($assignment === null) {
                continue;
            }

            /** @var AttendancePolicy|null $policy */
            $policy = AttendancePolicy::query()->find($assignment->attendance_policy_id);

            if ($policy !== null && $policy->is_active) {
                return $policy;
            }
        }

        throw new ValidationFailedException('No active attendance policy applies to this employee and date.');
    }

    /**
     * Diagnostic view of Employee -> Branch -> Tenant fallback order.
     *
     * @return Collection<string, AttendancePolicyAssignment|null>
     */
    public function priorityChain(Employee $employee, CarbonImmutable $date): Collection
    {
        $tenantId = $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for attendance policy resolution.');

        $day = $date->toDateString();

        $employeeAssignment = $this->queryForDate($day)
            ->where('employee_id', $employee->id)
            ->orderByDesc('effective_from')
            ->first();

        $branchIds = DB::table('employee_branch_assignments')
            ->where('tenant_id', $tenantId)
            ->where('employee_id', $employee->id)
            ->where('effective_from', '<=', $day)
            ->where(function ($query) use ($day): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $day);
            })
            ->pluck('branch_id');

        $branchAssignment = $this->queryForDate($day)
            ->whereIn('branch_id', $branchIds)
            ->orderByDesc('effective_from')
            ->first();

        $tenantAssignment = $this->queryForDate($day)
            ->whereNull('branch_id')
            ->whereNull('employee_id')
            ->orderByDesc('effective_from')
            ->first();

        /** @var Collection<string, AttendancePolicyAssignment|null> $chain */
        $chain = collect([
            'employee' => $employeeAssignment,
            'branch' => $branchAssignment,
            'tenant' => $tenantAssignment,
        ]);

        return $chain;
    }

    /**
     * @return Builder<AttendancePolicyAssignment>
     */
    private function queryForDate(string $day): Builder
    {
        return AttendancePolicyAssignment::query()
            ->where('effective_from', '<=', $day)
            ->where(function ($query) use ($day): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $day);
            });
    }
}
