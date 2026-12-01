<?php

use App\Enums\EmployeeStatus;
use App\Exceptions\Domain\ScheduleConflictException;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Services\Scheduling\ShiftAssignmentService;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    app(ClockService::class)->setTestNow(CarbonImmutable::create(2026, 1, 15, 10, 0, 0, 'UTC'));
});

afterEach(function (): void {
    app(ClockService::class)->clearTestNow();
});

it('stores shift times in UTC and derives local wall time in the tenant timezone', function (): void {
    $tenant = Tenant::factory()->create();

    app(TenantManager::class)->runFor($tenant, function (): void {
        TenantSetting::factory()->create(['timezone' => 'America/New_York']);
        $branch = Branch::factory()->create();
        $employee = Employee::factory()->create(['status' => EmployeeStatus::Active]);

        $start = CarbonImmutable::parse('2026-01-20 10:00:00', 'UTC');
        $shift = app(ShiftAssignmentService::class)->assign($employee, $branch, $start, $start->addHours(8));

        expect($shift->scheduled_start_at->toIso8601String())->toBe($start->toIso8601String())
            ->and($shift->timezone)->toBe('America/New_York')
            ->and($shift->local_start_at->toTimeString())->toBe('05:00:00');
    });
});

it('rejects overlapping shifts for the same employee', function (): void {
    $tenant = Tenant::factory()->create();

    app(TenantManager::class)->runFor($tenant, function (): void {
        TenantSetting::factory()->create(['timezone' => 'UTC']);
        $branch = Branch::factory()->create();
        $employee = Employee::factory()->create(['status' => EmployeeStatus::Active]);
        $service = app(ShiftAssignmentService::class);

        $start = CarbonImmutable::parse('2026-01-20 10:00:00', 'UTC');
        $service->assign($employee, $branch, $start, $start->addHours(8));

        $overlappingStart = $start->addHours(2);

        expect(fn () => $service->assign($employee, $branch, $overlappingStart, $overlappingStart->addHours(4)))
            ->toThrow(ScheduleConflictException::class);
    });
});
