<?php

namespace App\Services\Attendance;

use App\Enums\AdjustmentStatus;
use App\Enums\AttendanceEventType;
use App\Enums\AttendanceSource;
use App\Enums\ValidationStatus;
use App\Events\AttendanceAdjustmentApproved;
use App\Exceptions\Domain\SelfApprovalNotAllowedException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\AttendanceAdjustment;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\TenantMembership;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Support\Facades\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceAdjustmentService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    public function request(
        AttendanceRecord $record,
        TenantMembership $requestedBy,
        AttendanceEventType $proposedEventType,
        CarbonImmutable $proposedOccurredAt,
        string $reason,
        ?AttendanceEvent $targetEvent = null,
    ): AttendanceAdjustment {
        $this->requireTenantId();

        if (trim($reason) === '') {
            throw new ValidationFailedException('A reason is required for an attendance adjustment.');
        }

        return DB::transaction(function () use ($record, $requestedBy, $proposedEventType, $proposedOccurredAt, $reason, $targetEvent): AttendanceAdjustment {
            /** @var AttendanceAdjustment $adjustment */
            $adjustment = AttendanceAdjustment::query()->create([
                'attendance_record_id' => $record->id,
                'target_event_id' => $targetEvent?->id,
                'requested_by_membership_id' => $requestedBy->id,
                'proposed_event_type' => $proposedEventType,
                'proposed_occurred_at' => $proposedOccurredAt,
                'original_snapshot' => $record->getAttributes(),
                'reason' => $reason,
                'status' => AdjustmentStatus::Pending,
                'created_at' => $this->clock->now(),
            ]);

            return $adjustment;
        });
    }

    public function approve(
        AttendanceAdjustment $adjustment,
        TenantMembership $reviewer,
        ?string $note = null,
    ): AttendanceAdjustment {
        $this->requireTenantId();
        $this->assertNotSelfApproval($adjustment, $reviewer);

        return DB::transaction(function () use ($adjustment, $reviewer, $note): AttendanceAdjustment {
            $adjustment->reviewed_by_membership_id = $reviewer->id;
            $adjustment->reviewed_at = $this->clock->now();
            $adjustment->decision_note = $note;
            $adjustment->transitionTo(AdjustmentStatus::Approved);

            if ($adjustment->resulting_event_id === null) {
                $this->applyAsManualEvent($adjustment);
            }

            DB::afterCommit(fn (): mixed => event(new AttendanceAdjustmentApproved($adjustment)));

            return $adjustment;
        });
    }

    public function reject(
        AttendanceAdjustment $adjustment,
        TenantMembership $reviewer,
        string $note,
    ): AttendanceAdjustment {
        $this->requireTenantId();
        $this->assertNotSelfApproval($adjustment, $reviewer);

        return DB::transaction(function () use ($adjustment, $reviewer, $note): AttendanceAdjustment {
            $adjustment->reviewed_by_membership_id = $reviewer->id;
            $adjustment->reviewed_at = $this->clock->now();
            $adjustment->decision_note = $note;
            $adjustment->transitionTo(AdjustmentStatus::Rejected);

            return $adjustment;
        });
    }

    public function applyAsManualEvent(AttendanceAdjustment $adjustment): AttendanceEvent
    {
        $this->requireTenantId();

        if ($adjustment->status !== AdjustmentStatus::Approved) {
            throw new ValidationFailedException('Only an approved adjustment can be applied as a manual event.');
        }

        if ($adjustment->resulting_event_id !== null) {
            /** @var AttendanceEvent $existing */
            $existing = AttendanceEvent::query()->findOrFail($adjustment->resulting_event_id);

            return $existing;
        }

        return DB::transaction(function () use ($adjustment): AttendanceEvent {
            $record = $adjustment->record;

            if ($record === null) {
                throw new ValidationFailedException('The adjustment must reference an attendance record.');
            }

            /** @var AttendanceEvent $event */
            $event = AttendanceEvent::query()->create([
                'event_uuid' => (string) Str::uuid(),
                'employee_id' => $record->employee_id,
                'shift_assignment_id' => $record->shift_assignment_id,
                'device_id' => null,
                'sync_operation_id' => null,
                'event_type' => $adjustment->proposed_event_type,
                'source' => AttendanceSource::Manual,
                'client_occurred_at' => $adjustment->proposed_occurred_at,
                'normalized_occurred_at' => $adjustment->proposed_occurred_at,
                'server_received_at' => $this->clock->now(),
                'validation_status' => ValidationStatus::Accepted,
                'metadata' => [
                    'attendance_adjustment_id' => $adjustment->id,
                    'manual' => true,
                ],
                'created_at' => $this->clock->now(),
            ]);

            $adjustment->resulting_event_id = $event->id;
            $adjustment->save();

            Audit::record('adjustment.manual_event_applied', $event, [], [
                'attendance_adjustment_id' => $adjustment->id,
                'event_type' => $adjustment->proposed_event_type->value,
            ]);

            return $event;
        });
    }

    private function assertNotSelfApproval(
        AttendanceAdjustment $adjustment,
        TenantMembership $reviewer,
    ): void {
        if ($adjustment->requested_by_membership_id === $reviewer->id) {
            throw new SelfApprovalNotAllowedException('An attendance adjustment cannot be approved by its requester.');
        }
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for attendance adjustments.');
    }
}
