<?php

namespace App\Services\Scheduling;

use App\Enums\EmployeeStatus;
use App\Enums\ShiftStatus;
use App\Events\ScheduleGenerated;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\EmployeeWorkSchedule;
use App\Models\Holiday;
use App\Models\ShiftAssignment;
use App\Models\ShiftTemplate;
use App\Models\TenantSetting;
use App\Models\WorkScheduleTemplateDay;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ScheduleGenerationService
{
    public function __construct(
        protected ShiftAssignmentService $shifts,
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    public function generateForEmployee(
        Employee $employee,
        CarbonImmutable $from,
        CarbonImmutable $to,
        ?Branch $branch = null,
    ): Collection {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $tenantId);

        if ($branch !== null) {
            $this->assertSameTenant($branch->tenant_id, $tenantId);
        }

        if ($employee->status !== EmployeeStatus::Active) {
            throw new ValidationFailedException('Shifts cannot be generated for an inactive employee.');
        }

        $planned = $this->planFor($employee, $from, $to, $branch);

        /** @var Collection<int, ShiftAssignment> $generated */
        $generated = DB::transaction(function () use ($planned, $employee, $from, $to, $branch): Collection {
            $shifts = new Collection;

            foreach ($planned as $item) {
                /** @var Branch $shiftBranch */
                $shiftBranch = Branch::query()->findOrFail($item['branch_id']);
                /** @var ShiftTemplate $template */
                $template = ShiftTemplate::query()->findOrFail($item['shift_template_id']);
                /** @var EmployeeWorkSchedule $workSchedule */
                $workSchedule = EmployeeWorkSchedule::query()->findOrFail($item['employee_work_schedule_id']);

                $shifts->push($this->shifts->assign(
                    $employee,
                    $shiftBranch,
                    $item['scheduled_start_at'],
                    $item['scheduled_end_at'],
                    $template,
                    $item['planned_break_minutes'],
                    null,
                    null,
                    $workSchedule,
                ));
            }

            DB::afterCommit(fn (): mixed => event(new ScheduleGenerated(
                $employee,
                $from,
                $to,
                $shifts->count(),
                $branch,
            )));

            return $shifts;
        });

        return $generated;
    }

    public function generateForBranch(Branch $branch, CarbonImmutable $from, CarbonImmutable $to): Collection
    {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($branch->tenant_id, $tenantId);

        $employeeIds = EmployeeWorkSchedule::query()
            ->where('branch_id', $branch->id)
            ->where('effective_from', '<=', $to->toDateString())
            ->where(function ($query) use ($from): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $from->toDateString());
            })
            ->distinct()
            ->pluck('employee_id');

        /** @var Collection<int, Employee> $employees */
        $employees = Employee::query()
            ->whereIn('id', $employeeIds)
            ->where('status', EmployeeStatus::Active)
            ->get();

        /** @var Collection<int, ShiftAssignment> $all */
        $all = new Collection;

        foreach ($employees as $employee) {
            $all = $all->merge($this->generateForEmployee($employee, $from, $to, $branch));
        }

        return $all;
    }

    /**
     * Unsaved shift models describing what would be generated. Nothing is written.
     *
     * @return Collection<int, ShiftAssignment>
     */
    public function preview(Employee $employee, CarbonImmutable $from, CarbonImmutable $to, ?Branch $branch = null): Collection
    {
        $this->requireTenantId();

        /** @var Collection<int, ShiftAssignment> $preview */
        $preview = new Collection;

        foreach ($this->planFor($employee, $from, $to, $branch) as $item) {
            $preview->push(new ShiftAssignment([
                'employee_id' => $item['employee_id'],
                'branch_id' => $item['branch_id'],
                'shift_template_id' => $item['shift_template_id'],
                'employee_work_schedule_id' => $item['employee_work_schedule_id'],
                'shift_date' => $item['shift_date'],
                'timezone' => $item['timezone'],
                'local_start_at' => $item['local_start_at'],
                'local_end_at' => $item['local_end_at'],
                'scheduled_start_at' => $item['scheduled_start_at'],
                'scheduled_end_at' => $item['scheduled_end_at'],
                'planned_break_minutes' => $item['planned_break_minutes'],
                'status' => ShiftStatus::Scheduled,
            ]));
        }

        return $preview;
    }

    /**
     * @return array<int, array{employee_id: int, branch_id: int, shift_template_id: int, employee_work_schedule_id: int, shift_date: string, timezone: string, local_start_at: string, local_end_at: string, scheduled_start_at: CarbonImmutable, scheduled_end_at: CarbonImmutable, planned_break_minutes: int}>
     */
    private function planFor(
        Employee $employee,
        CarbonImmutable $from,
        CarbonImmutable $to,
        ?Branch $branch = null,
    ): array {
        $timezone = $this->tenantTimezone();
        $planned = [];
        $cursor = CarbonImmutable::parse($from->toDateString(), 'UTC')->startOfDay();
        $last = CarbonImmutable::parse($to->toDateString(), 'UTC')->startOfDay();

        while ($cursor->lessThanOrEqualTo($last)) {
            $schedule = $this->scheduleForDate($employee, $cursor, $branch);

            if ($schedule !== null && ! $this->isBlocked($employee, $cursor, $schedule->branch_id, $timezone)) {
                $days = WorkScheduleTemplateDay::query()
                    ->where('work_schedule_template_id', $schedule->work_schedule_template_id)
                    ->where('day_of_week', $cursor->dayOfWeekIso)
                    ->where('is_working_day', true)
                    ->orderBy('sequence_number')
                    ->get();

                foreach ($days as $day) {
                    /** @var ShiftTemplate|null $template */
                    $template = ShiftTemplate::query()->find($day->shift_template_id);

                    if ($template === null || ! $template->is_active) {
                        continue;
                    }

                    $start = CarbonImmutable::parse(
                        $cursor->toDateString().' '.$template->start_time,
                        $timezone,
                    )->utc();
                    $endDate = $template->crosses_midnight ? $cursor->addDay() : $cursor;
                    $end = CarbonImmutable::parse(
                        $endDate->toDateString().' '.$template->end_time,
                        $timezone,
                    )->utc();

                    if (! $end->greaterThan($start)) {
                        continue;
                    }

                    $planned[] = [
                        'employee_id' => $employee->id,
                        'branch_id' => $schedule->branch_id,
                        'shift_template_id' => $template->id,
                        'employee_work_schedule_id' => $schedule->id,
                        'shift_date' => $cursor->toDateString(),
                        'timezone' => $timezone,
                        'local_start_at' => $start->setTimezone($timezone)->toDateTimeString(),
                        'local_end_at' => $end->setTimezone($timezone)->toDateTimeString(),
                        'scheduled_start_at' => $start,
                        'scheduled_end_at' => $end,
                        'planned_break_minutes' => $template->planned_break_minutes,
                    ];
                }
            }

            $cursor = $cursor->addDay();
        }

        return $planned;
    }

    private function scheduleForDate(
        Employee $employee,
        CarbonImmutable $date,
        ?Branch $branch = null,
    ): ?EmployeeWorkSchedule {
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

    private function isBlocked(Employee $employee, CarbonImmutable $date, int $branchId, string $timezone): bool
    {
        $holiday = Holiday::query()
            ->where('holiday_date', $date->toDateString())
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('branch_id')->orWhere('branch_id', $branchId);
            })
            ->exists();

        if ($holiday) {
            return true;
        }

        $dayStart = CarbonImmutable::parse($date->toDateString().' 00:00:00', $timezone)->utc();
        $dayEnd = CarbonImmutable::parse($date->toDateString().' 23:59:59', $timezone)->utc();

        return EmployeeLeave::query()
            ->where('employee_id', $employee->id)
            ->where('status', 'APPROVED')
            ->where('starts_at', '<=', $dayEnd)
            ->where('ends_at', '>=', $dayStart)
            ->exists();
    }

    private function tenantTimezone(): string
    {
        /** @var TenantSetting|null $settings */
        $settings = TenantSetting::query()->where('tenant_id', $this->requireTenantId())->first();

        return $settings?->timezone ?: 'Africa/Cairo';
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for schedule generation.');
    }

    private function assertSameTenant(?int $tenantId, int $expected): void
    {
        if ($tenantId !== null && $tenantId !== $expected) {
            throw new TenantMismatchException('The related record belongs to another tenant.');
        }
    }
}
