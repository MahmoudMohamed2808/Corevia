<?php

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Tenant;
use App\Services\Staff\EmployeeService;
use App\Services\Staff\TechnicianService;
use App\Services\Support\TenantManager;

it('hires an employee with a primary branch assignment and promotes them to technician', function (): void {
    $tenant = Tenant::factory()->create();

    app(TenantManager::class)->runFor($tenant, function (): void {
        $branch = Branch::factory()->create();
        $service = app(EmployeeService::class);

        $employee = $service->hire([
            'employee_code' => 'EMP-1001',
            'first_name' => 'Nadia',
            'last_name' => 'Hassan',
            'employment_type' => EmploymentType::FullTime,
            'branch_id' => $branch->id,
            'hire_date' => '2026-01-15',
        ]);

        expect($employee->status)->toBe(EmployeeStatus::Active)
            ->and($employee->branches()->count())->toBe(1)
            ->and((bool) $employee->branches()->first()->pivot->is_primary)->toBeTrue();

        $profile = $service->promoteToTechnician($employee);

        expect($profile->employee_id)->toBe($employee->id)
            ->and(app(TechnicianService::class)->canReceive($profile))->toBeTrue();
    });
});

it('refuses to terminate an employee twice', function (): void {
    $tenant = Tenant::factory()->create();

    app(TenantManager::class)->runFor($tenant, function (): void {
        $branch = Branch::factory()->create();
        $service = app(EmployeeService::class);

        $employee = $service->hire([
            'employee_code' => 'EMP-2002',
            'first_name' => 'Omar',
            'last_name' => 'Ali',
            'employment_type' => EmploymentType::FullTime,
            'branch_id' => $branch->id,
        ]);

        $service->terminate($employee);

        expect(fn (): Employee => $service->terminate($employee->fresh()))
            ->toThrow(InvalidTransitionException::class);
    });
});
