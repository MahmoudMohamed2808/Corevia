<?php

namespace App\Services\Scheduling;

use App\Exceptions\Domain\ScheduleConflictException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeWorkSchedule;
use App\Models\TenantMembership;
use App\Models\WorkScheduleTemplate;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class WorkScheduleService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    public function assign(
        Employee $employee,
        WorkScheduleTemplate $template,
        Branch $branch,
        CarbonImmutable $effectiveFrom,
        ?TenantMembership $assignedBy = null,
    ): EmployeeWorkSchedule {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $tenantId);
        $this->assertSameTenant($template->tenant_id, $tenantId);
        $this->assertSameTenant($branch->tenant_id, $tenantId);

        if (! $template->is_active) {
            throw new ValidationFailedException('An inactive work schedule template cannot be assigned.');
        }

        $effectiveDate = $effectiveFrom->toDateString();

        return DB::transaction(function () use ($employee, $template, $branch, $effectiveDate, $assignedBy): EmployeeWorkSchedule {
            $overlaps = EmployeeWorkSchedule::query()
                ->where('employee_id', $employee->id)
                ->where('effective_from', '<=', $effectiveDate)
                ->where(function ($query) use ($effectiveDate): void {
                    $query->whereNull('effective_until')
                        ->orWhere('effective_until', '>=', $effectiveDate);
                })
                ->exists();

            if ($overlaps) {
                throw new ScheduleConflictException('The employee already has a work schedule covering this date.');
            }

            /** @var EmployeeWorkSchedule $schedule */
            $schedule = EmployeeWorkSchedule::query()->create([
                'employee_id' => $employee->id,
                'work_schedule_template_id' => $template->id,
                'branch_id' => $branch->id,
                'effective_from' => $effectiveDate,
                'effective_until' => null,
                'assigned_by_membership_id' => $assignedBy?->id,
                'created_at' => $this->clock->now(),
            ]);

            return $schedule;
        });
    }

    public function effectiveFor(
        Employee $employee,
        CarbonImmutable $date,
        ?Branch $branch = null,
    ): ?EmployeeWorkSchedule {
        $this->requireTenantId();

        /** @var EmployeeWorkSchedule|null $schedule */
        $schedule = EmployeeWorkSchedule::query()
            ->where('employee_id', $employee->id)
            ->when($branch !== null, fn ($query) => $query->where('branch_id', $branch->id))
            ->where('effective_from', '<=', $date->toDateString())
            ->where(function ($query) use ($date): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $date->toDateString());
            })
            ->orderByDesc('effective_from')
            ->first();

        return $schedule;
    }

    public function end(EmployeeWorkSchedule $schedule, CarbonImmutable $effectiveUntil): EmployeeWorkSchedule
    {
        $this->requireTenantId();

        $endDate = $effectiveUntil->toDateString();

        if ($endDate < $schedule->effective_from->toDateString()) {
            throw new ValidationFailedException('The end date cannot precede the effective date.');
        }

        if ($schedule->effective_until !== null && $endDate < $schedule->effective_until->toDateString()) {
            throw new ValidationFailedException('A work schedule cannot end before its current end date.');
        }

        return DB::transaction(function () use ($schedule, $endDate): EmployeeWorkSchedule {
            $schedule->effective_until = $endDate;
            $schedule->save();

            return $schedule;
        });
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for work schedule operations.');
    }

    private function assertSameTenant(?int $tenantId, int $expected): void
    {
        if ($tenantId !== null && $tenantId !== $expected) {
            throw new TenantMismatchException('The related record belongs to another tenant.');
        }
    }
}
