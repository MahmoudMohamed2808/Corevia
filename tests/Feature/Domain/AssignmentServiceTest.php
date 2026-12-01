<?php

use App\Enums\AvailabilityStatus;
use App\Enums\WorkOrderStatus;
use App\Exceptions\Domain\InsufficientCapacityException;
use App\Models\Employee;
use App\Models\TechnicianProfile;
use App\Models\Tenant;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Services\WorkOrder\AssignmentService;

it('rejects an assignment when the technician has reached maximum capacity', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $employee = Employee::factory()->technician()->create();

    TechnicianProfile::factory()->create([
        'employee_id' => $employee->id,
        'max_open_jobs' => 1,
        'availability_status' => AvailabilityStatus::Available,
        'can_receive_assignments' => true,
    ]);

    $existingWorkOrder = WorkOrder::factory()->create();
    WorkOrderAssignment::factory()->create([
        'work_order_id' => $existingWorkOrder->id,
        'employee_id' => $employee->id,
        'status' => 'ASSIGNED',
    ]);

    $targetWorkOrder = WorkOrder::factory()->create();

    expect(fn () => app(AssignmentService::class)->assign($targetWorkOrder, $employee))
        ->toThrow(InsufficientCapacityException::class);

    expect(WorkOrderAssignment::query()->where('work_order_id', $targetWorkOrder->id)->exists())->toBeFalse();
});

it('assigns an available technician and records the assignment', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $employee = Employee::factory()->technician()->create();

    TechnicianProfile::factory()->create([
        'employee_id' => $employee->id,
        'max_open_jobs' => 2,
        'availability_status' => AvailabilityStatus::Available,
        'can_receive_assignments' => true,
    ]);

    $workOrder = WorkOrder::factory()->create();

    $assignment = app(AssignmentService::class)->assign($workOrder, $employee);

    expect($assignment->status)->toBe('ASSIGNED')
        ->and($workOrder->fresh()->status)->toBe(WorkOrderStatus::Assigned);
});
