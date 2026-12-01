<?php

namespace App\Services\Scheduling;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftStatus;
use App\Events\ShiftAssigned;
use App\Exceptions\Domain\ScheduleConflictException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeWorkSchedule;
use App\Models\ShiftAssignment;
use App\Models\ShiftTemplate;
use App\Models\TenantMembership;
use App\Models\TenantSetting;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ShiftAssignmentService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    public function assign(
        Employee $employee,
        Branch $branch,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        ?ShiftTemplate $template = null,
        ?int $plannedBreakMinutes = null,
        ?TenantMembership $assignedBy = null,
        ?string $notes = null,
        ?EmployeeWorkSchedule $workSchedule = null,
    ): ShiftAssignment {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $tenantId);
        $this->assertSameTenant($branch->tenant_id, $tenantId);

        $start = $startsAtUtc->utc();
        $end = $endsAtUtc->utc();

        if (! $end->greaterThan($start)) {
            throw new ValidationFailedException('A shift must end after it starts.');
        }

        if ($employee->status !== EmployeeStatus::Active) {
            throw new ValidationFailedException('An inactive employee cannot receive a shift.');
        }

        if ($template !== null && $template->tenant_id !== $tenantId) {
            throw new TenantMismatchException('The shift template belongs to another tenant.');
        }

        return DB::transaction(function () use ($employee, $branch, $start, $end, $template, $plannedBreakMinutes, $assignedBy, $notes, $workSchedule): ShiftAssignment {
            $this->assertNoOverlap($employee, $start, $end);

            $timezone = $this->tenantTimezone();
            $localStart = $start->setTimezone($timezone);

            /** @var ShiftAssignment $shift */
            $shift = ShiftAssignment::query()->create([
                'employee_id' => $employee->id,
                'branch_id' => $branch->id,
                'shift_template_id' => $template?->id,
                'employee_work_schedule_id' => $workSchedule?->id,
                'shift_date' => $localStart->toDateString(),
                'timezone' => $timezone,
                'local_start_at' => $localStart->toDateTimeString(),
                'local_end_at' => $end->setTimezone($timezone)->toDateTimeString(),
                'scheduled_start_at' => $start,
                'scheduled_end_at' => $end,
                'planned_break_minutes' => $plannedBreakMinutes ?? $template?->planned_break_minutes ?? 0,
                'status' => ShiftStatus::Scheduled,
                'assigned_by_membership_id' => $assignedBy?->id,
                'assigned_at' => $this->clock->now(),
                'notes' => $notes,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new ShiftAssigned($shift)));

            return $shift;
        });
    }

    public function reschedule(
        ShiftAssignment $shift,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
    ): ShiftAssignment {
        $this->requireTenantId();

        $start = $startsAtUtc->utc();
        $end = $endsAtUtc->utc();

        if (! $end->greaterThan($start)) {
            throw new ValidationFailedException('A shift must end after it starts.');
        }

        if ($shift->status === ShiftStatus::Cancelled || $shift->status === ShiftStatus::Completed) {
            throw new ValidationFailedException('A closed shift cannot be rescheduled.');
        }

        return DB::transaction(function () use ($shift, $start, $end): ShiftAssignment {
            $employee = $shift->employee;
            $this->assertNoOverlap($employee, $start, $end, $shift->id);

            $timezone = $shift->timezone ?: $this->tenantTimezone();
            $localStart = $start->setTimezone($timezone);

            $shift->shift_date = $localStart->toDateString();
            $shift->local_start_at = $localStart->toDateTimeString();
            $shift->local_end_at = $end->setTimezone($timezone)->toDateTimeString();
            $shift->scheduled_start_at = $start;
            $shift->scheduled_end_at = $end;
            $shift->save();

            return $shift;
        });
    }

    public function cancel(ShiftAssignment $shift, ?string $reason = null): ShiftAssignment
    {
        $this->requireTenantId();

        return DB::transaction(function () use ($shift, $reason): ShiftAssignment {
            if ($reason !== null && $reason !== '') {
                $shift->notes = trim(($shift->notes ?? '')."\n".'Cancelled: '.$reason);
            }

            $shift->transitionTo(ShiftStatus::Cancelled);

            return $shift;
        });
    }

    public function assertNoOverlap(
        Employee $employee,
        CarbonImmutable $startsAtUtc,
        CarbonImmutable $endsAtUtc,
        ?int $excludeAssignmentId = null,
    ): void {
        DB::transaction(function () use ($employee, $startsAtUtc, $endsAtUtc, $excludeAssignmentId): void {
            $overlaps = ShiftAssignment::query()
                ->where('employee_id', $employee->id)
                ->where('status', '!=', ShiftStatus::Cancelled)
                ->where('scheduled_start_at', '<', $endsAtUtc->utc())
                ->where('scheduled_end_at', '>', $startsAtUtc->utc())
                ->when($excludeAssignmentId !== null, fn ($query) => $query->whereKeyNot($excludeAssignmentId))
                ->exists();

            if ($overlaps) {
                throw new ScheduleConflictException('The employee already has a shift overlapping this window.');
            }
        });
    }

    private function tenantTimezone(): string
    {
        $tenantId = $this->requireTenantId();

        /** @var TenantSetting|null $settings */
        $settings = TenantSetting::query()->where('tenant_id', $tenantId)->first();

        return $settings?->timezone ?: 'Africa/Cairo';
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for scheduling operations.');
    }

    private function assertSameTenant(?int $tenantId, int $expected): void
    {
        if ($tenantId !== null && $tenantId !== $expected) {
            throw new TenantMismatchException('The related record belongs to another tenant.');
        }
    }
}
