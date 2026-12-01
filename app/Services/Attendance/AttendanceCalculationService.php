<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceEventType;
use App\Enums\AttendanceStatus;
use App\Enums\ValidationStatus;
use App\Events\AttendanceRecordValidated;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\AttendanceEvent;
use App\Models\AttendancePolicy;
use App\Models\AttendanceRecord;
use App\Models\ShiftAssignment;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceCalculationService
{
    public function __construct(
        protected AttendancePolicyResolver $policies,
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    /**
     * @param  array{grace_period_minutes: int, late_after_minutes: int, allow_offline_attendance: bool, require_location: bool, planned_break_minutes: int, scheduled_start_at: string, scheduled_end_at: string}  $snapshot
     */
    public function recalculate(AttendanceRecord $record): AttendanceRecord
    {
        $this->requireTenantId();

        return DB::transaction(function () use ($record): AttendanceRecord {
            $snapshot = $record->policy_snapshot;

            if (! is_array($snapshot) || $snapshot === []) {
                /** @var AttendancePolicy $policy */
                $policy = $this->policies->resolve($record->employee, CarbonImmutable::parse($record->attendance_date->toDateString(), 'UTC'));
                $snapshot = $this->snapshotFor($policy, $record->shift);
            }

            $events = $this->acceptedEvents($record);
            $checkIn = $this->firstOfType($events, AttendanceEventType::CheckIn);
            $checkOut = $this->lastOfType($events, AttendanceEventType::CheckOut);
            $breakMinutes = $this->breakMinutes($events);

            $workedMinutes = $checkIn !== null && $checkOut !== null
                ? max(0, (int) $checkIn->diffInMinutes($checkOut) - $breakMinutes)
                : 0;

            $lateMinutes = $checkIn !== null
                ? $this->lateMinutesFor($checkIn, $snapshot)
                : 0;

            $earlyLeaveMinutes = 0;
            $overtimeMinutes = 0;
            $scheduledStartAt = $snapshot['scheduled_start_at'] ?? '';
            $scheduledEndAt = $snapshot['scheduled_end_at'] ?? '';
            $scheduledStart = $scheduledStartAt !== '' ? CarbonImmutable::parse($scheduledStartAt) : null;
            $scheduledEnd = $scheduledEndAt !== '' ? CarbonImmutable::parse($scheduledEndAt) : null;
            $plannedMinutes = $scheduledStart !== null && $scheduledEnd !== null
                ? max(0, (int) $scheduledStart->diffInMinutes($scheduledEnd) - (int) ($snapshot['planned_break_minutes'] ?? 0))
                : 0;

            if ($checkOut !== null && $scheduledEnd !== null && $scheduledEnd->greaterThan($checkOut)) {
                $earlyLeaveMinutes = (int) $checkOut->diffInMinutes($scheduledEnd);
            }

            if ($workedMinutes > $plannedMinutes) {
                $overtimeMinutes = $workedMinutes - $plannedMinutes;
            }

            $status = match (true) {
                $checkIn === null => AttendanceStatus::Absent,
                $checkOut === null => AttendanceStatus::Incomplete,
                $lateMinutes > ($snapshot['late_after_minutes'] ?? 0) => AttendanceStatus::Late,
                default => AttendanceStatus::Present,
            };

            $validationStatus = match (true) {
                $events->contains(fn (AttendanceEvent $event): bool => $event->validation_status === ValidationStatus::RequiresReview) => ValidationStatus::RequiresReview,
                $checkIn !== null && $checkOut !== null => ValidationStatus::Validated,
                default => ValidationStatus::Pending,
            };

            $record->update([
                'first_check_in_at' => $checkIn?->normalized_occurred_at,
                'last_check_out_at' => $checkOut?->normalized_occurred_at,
                'worked_minutes' => $workedMinutes,
                'break_minutes' => $breakMinutes,
                'late_minutes' => $lateMinutes,
                'early_leave_minutes' => $earlyLeaveMinutes,
                'overtime_minutes' => $overtimeMinutes,
                'attendance_status' => $status,
                'validation_status' => $validationStatus,
                'policy_snapshot' => $snapshot,
                'calculated_at' => $this->clock->now(),
            ]);

            if ($validationStatus === ValidationStatus::Validated) {
                DB::afterCommit(fn (): mixed => event(new AttendanceRecordValidated($record)));
            }

            return $record;
        });
    }

    public function calculateWorked(AttendanceRecord $record): int
    {
        $this->requireTenantId();

        $events = $this->acceptedEvents($record);
        $checkIn = $this->firstOfType($events, AttendanceEventType::CheckIn);
        $checkOut = $this->lastOfType($events, AttendanceEventType::CheckOut);

        if ($checkIn === null || $checkOut === null) {
            return 0;
        }

        return max(0, (int) $checkIn->diffInMinutes($checkOut) - $this->breakMinutes($events));
    }

    public function calculateLate(AttendanceRecord $record): int
    {
        $this->requireTenantId();

        $snapshot = is_array($record->policy_snapshot) ? $record->policy_snapshot : null;
        $scheduledStartAt = $snapshot['scheduled_start_at'] ?? null;
        $graceMinutes = (int) ($snapshot['grace_period_minutes'] ?? 0);

        if ($scheduledStartAt === null && $record->shift !== null) {
            $scheduledStartAt = $record->shift->scheduled_start_at?->toIso8601String();
        }

        if ($scheduledStartAt === null) {
            return 0;
        }

        $checkIn = $this->firstOfType($this->acceptedEvents($record), AttendanceEventType::CheckIn);

        if ($checkIn === null) {
            return 0;
        }

        return $this->lateMinutesFor($checkIn, [
            'scheduled_start_at' => $scheduledStartAt,
            'grace_period_minutes' => $graceMinutes,
        ]);
    }

    /**
     * @param  array{scheduled_start_at: string|null, grace_period_minutes: int}  $snapshot
     */
    private function lateMinutesFor(AttendanceEvent $checkIn, array $snapshot): int
    {
        if ($snapshot['scheduled_start_at'] === null || $snapshot['scheduled_start_at'] === '') {
            return 0;
        }

        $scheduledStart = CarbonImmutable::parse($snapshot['scheduled_start_at']);
        $occurredAt = $checkIn->normalized_occurred_at ?? $checkIn->client_occurred_at;

        if ($occurredAt === null || ! $occurredAt->greaterThan($scheduledStart)) {
            return 0;
        }

        return max(0, (int) $scheduledStart->diffInMinutes($occurredAt) - $snapshot['grace_period_minutes']);
    }

    /**
     * @return array{grace_period_minutes: int, late_after_minutes: int, allow_offline_attendance: bool, require_location: bool, planned_break_minutes: int, scheduled_start_at: string, scheduled_end_at: string}
     */
    private function snapshotFor(AttendancePolicy $policy, ?ShiftAssignment $shift): array
    {
        return [
            'grace_period_minutes' => $policy->grace_period_minutes,
            'late_after_minutes' => $policy->late_after_minutes,
            'allow_offline_attendance' => $policy->allow_offline_attendance,
            'require_location' => $policy->require_location,
            'planned_break_minutes' => $shift?->planned_break_minutes ?? 0,
            'scheduled_start_at' => $shift?->scheduled_start_at?->toIso8601String() ?? '',
            'scheduled_end_at' => $shift?->scheduled_end_at?->toIso8601String() ?? '',
        ];
    }

    /**
     * @return Collection<int, AttendanceEvent>
     */
    private function acceptedEvents(AttendanceRecord $record): Collection
    {
        if ($record->shift_assignment_id === null) {
            /** @var Collection<int, AttendanceEvent> $empty */
            $empty = new Collection;

            return $empty;
        }

        /** @var Collection<int, AttendanceEvent> $events */
        $events = AttendanceEvent::query()
            ->where('shift_assignment_id', $record->shift_assignment_id)
            ->where('validation_status', ValidationStatus::Accepted)
            ->orderBy('normalized_occurred_at')
            ->get();

        return $events;
    }

    /**
     * @param  Collection<int, AttendanceEvent>  $events
     */
    private function firstOfType(Collection $events, AttendanceEventType $type): ?AttendanceEvent
    {
        return $events->first(fn (AttendanceEvent $event): bool => $event->event_type === $type) ?: null;
    }

    /**
     * @param  Collection<int, AttendanceEvent>  $events
     */
    private function lastOfType(Collection $events, AttendanceEventType $type): ?AttendanceEvent
    {
        return $events->last(fn (AttendanceEvent $event): bool => $event->event_type === $type) ?: null;
    }

    /**
     * @param  Collection<int, AttendanceEvent>  $events
     */
    private function breakMinutes(Collection $events): int
    {
        $total = 0;
        $breakStartedAt = null;

        foreach ($events as $event) {
            if ($event->event_type === AttendanceEventType::BreakStart) {
                $breakStartedAt ??= $event->normalized_occurred_at;

                continue;
            }

            if ($event->event_type === AttendanceEventType::BreakEnd && $breakStartedAt !== null) {
                $total += (int) $breakStartedAt->diffInMinutes($event->normalized_occurred_at);
                $breakStartedAt = null;
            }
        }

        return $total;
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for attendance calculation.');
    }
}
