<?php

use App\Enums\AttendanceEventType;
use App\Enums\AttendanceSource;
use App\Enums\ValidationStatus;
use App\Exceptions\Domain\SelfApprovalNotAllowedException;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Services\Attendance\AttendanceAdjustmentService;
use App\Services\Attendance\AttendanceEventService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

it('ingests an attendance event only once for a given event uuid', function (): void {
    $tenant = Tenant::factory()->create();

    app(TenantManager::class)->runFor($tenant, function (): void {
        $employee = Employee::factory()->create();
        $service = app(AttendanceEventService::class);

        $payload = [
            'event_uuid' => (string) Str::uuid(),
            'employee_id' => $employee->id,
            'event_type' => AttendanceEventType::CheckIn,
            'source' => AttendanceSource::Online,
            'client_occurred_at' => CarbonImmutable::parse('2026-01-15 08:00:00', 'UTC'),
            'client_utc_offset_minutes' => 0,
            'server_received_at' => CarbonImmutable::parse('2026-01-15 08:00:05', 'UTC'),
        ];

        $first = $service->ingest($payload);
        $second = $service->ingest($payload);

        expect($second->id)->toBe($first->id)
            ->and(AttendanceEvent::query()->where('event_uuid', $payload['event_uuid'])->count())->toBe(1)
            ->and($first->validation_status)->toBe(ValidationStatus::Accepted)
            ->and($first->normalized_occurred_at->toIso8601String())->toBe('2026-01-15T08:00:00+00:00');
    });
});

it('forbids an attendance adjustment from being approved by its requester', function (): void {
    $tenant = Tenant::factory()->create();

    app(TenantManager::class)->runFor($tenant, function (): void {
        $record = AttendanceRecord::factory()->create();
        $requester = TenantMembership::factory()->create();
        $service = app(AttendanceAdjustmentService::class);

        $adjustment = $service->request(
            $record,
            $requester,
            AttendanceEventType::CheckIn,
            CarbonImmutable::parse('2026-01-15 09:00:00', 'UTC'),
            'Forgot to check in',
        );

        expect(fn () => $service->approve($adjustment, $requester))
            ->toThrow(SelfApprovalNotAllowedException::class);
    });
});
