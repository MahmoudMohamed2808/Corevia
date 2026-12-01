<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceEventType;
use App\Enums\AttendanceSource;
use App\Enums\ValidationStatus;
use App\Events\AttendanceEventAccepted;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\AttendanceEvent;
use App\Models\SyncOperation;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class AttendanceEventService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    /**
     * @param  SyncOperation|array{event_uuid: string, employee_id: int, event_type: AttendanceEventType|string, source: AttendanceSource|string, shift_assignment_id?: int|null, device_id?: int|null, sync_operation_id?: int|null, client_occurred_at?: CarbonImmutable|null, client_timezone?: string|null, client_utc_offset_minutes?: int|null, device_clock_offset_seconds?: int|null, server_received_at?: CarbonImmutable|null, latitude?: float|null, longitude?: float|null, location_accuracy_meters?: float|null, metadata?: array<string, mixed>|null}  $payload
     */
    public function ingest(SyncOperation|array $payload): AttendanceEvent
    {
        $tenantId = $this->requireTenantId();

        if ($payload instanceof SyncOperation) {
            /** @var array<string, mixed> $raw */
            $raw = $payload->payload ?? [];
            $raw['sync_operation_id'] = $payload->id;
            $raw['device_id'] ??= $payload->device_id;
            $raw['server_received_at'] ??= $payload->server_received_at ?? $this->clock->now();
            $payload = $raw;
        }

        if (! isset($payload['event_uuid'], $payload['employee_id'], $payload['event_type'], $payload['source'])) {
            throw new ValidationFailedException('An attendance event requires event_uuid, employee_id, event_type and source.');
        }

        return DB::transaction(function () use ($payload): AttendanceEvent {
            /** @var AttendanceEvent|null $existing */
            $existing = AttendanceEvent::query()
                ->where('event_uuid', $payload['event_uuid'])
                ->first();

            if ($existing !== null) {
                return $existing;
            }

            $receivedAt = $payload['server_received_at'] ?? $this->clock->now();

            /** @var AttendanceEvent $event */
            $event = AttendanceEvent::query()->create([
                'event_uuid' => (string) $payload['event_uuid'],
                'employee_id' => $payload['employee_id'],
                'shift_assignment_id' => $payload['shift_assignment_id'] ?? null,
                'device_id' => $payload['device_id'] ?? null,
                'sync_operation_id' => $payload['sync_operation_id'] ?? null,
                'event_type' => $this->eventType($payload['event_type']),
                'source' => $this->source($payload['source']),
                'client_occurred_at' => $payload['client_occurred_at'] ?? null,
                'client_timezone' => $payload['client_timezone'] ?? null,
                'client_utc_offset_minutes' => $payload['client_utc_offset_minutes'] ?? null,
                'device_clock_offset_seconds' => $payload['device_clock_offset_seconds'] ?? null,
                'server_received_at' => $receivedAt,
                'latitude' => $payload['latitude'] ?? null,
                'longitude' => $payload['longitude'] ?? null,
                'location_accuracy_meters' => $payload['location_accuracy_meters'] ?? null,
                'validation_status' => ValidationStatus::Pending,
                'metadata' => $payload['metadata'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            $this->normalizeTime($event);
            $drift = $this->detectClockDrift($event);

            if (abs($drift) > 300) {
                $event->validation_status = ValidationStatus::RequiresReview;
                $event->rejection_reason = 'CLOCK_DRIFT';
            } else {
                $event->validation_status = ValidationStatus::Accepted;
            }

            $event->save();

            if ($event->validation_status === ValidationStatus::Accepted) {
                DB::afterCommit(fn (): mixed => event(new AttendanceEventAccepted($event)));
            }

            return $event;
        });
    }

    public function normalizeTime(AttendanceEvent $event): AttendanceEvent
    {
        $this->requireTenantId();

        if ($event->client_occurred_at === null) {
            return $event;
        }

        if ($event->client_timezone !== null) {
            $normalized = CarbonImmutable::parse(
                $event->client_occurred_at->toDateTimeString(),
                $event->client_timezone,
            )->utc();
        } elseif ($event->client_utc_offset_minutes !== null) {
            $normalized = $event->client_occurred_at->copy()->subMinutes($event->client_utc_offset_minutes);
        } else {
            $normalized = $event->client_occurred_at->copy()->utc();
        }

        if ($event->device_clock_offset_seconds !== null) {
            $normalized = $normalized->subSeconds($event->device_clock_offset_seconds);
        }

        $event->normalized_occurred_at = $normalized;

        return $event;
    }

    public function detectClockDrift(AttendanceEvent $event): int
    {
        $this->requireTenantId();

        if ($event->source === AttendanceSource::Offline) {
            return 0;
        }

        if ($event->normalized_occurred_at === null || $event->server_received_at === null) {
            return 0;
        }

        return $event->normalized_occurred_at->getTimestamp()
            - $event->server_received_at->getTimestamp();
    }

    private function eventType(AttendanceEventType|string $value): AttendanceEventType
    {
        return $value instanceof AttendanceEventType ? $value : AttendanceEventType::from($value);
    }

    private function source(AttendanceSource|string $value): AttendanceSource
    {
        return $value instanceof AttendanceSource ? $value : AttendanceSource::from($value);
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for attendance ingestion.');
    }
}
