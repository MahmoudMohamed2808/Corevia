<?php

use App\Enums\WorkOrderStatus;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\Tenant;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusHistory;
use App\Services\WorkOrder\WorkOrderService;
use App\Services\WorkOrder\WorkOrderStateMachine;

it('records every allowed state transition in the status history', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $workOrder = WorkOrder::factory()->create();
    $stateMachine = app(WorkOrderStateMachine::class);

    expect($stateMachine->allowed()[WorkOrderStatus::Draft->value])
        ->toContain(WorkOrderStatus::Scheduled->value);

    $stateMachine->transition($workOrder, WorkOrderStatus::Scheduled, 'Ready for dispatch');

    expect($workOrder->fresh()->status)->toBe(WorkOrderStatus::Scheduled)
        ->and(WorkOrderStatusHistory::query()->where('work_order_id', $workOrder->id)->count())->toBe(1);

    $stateMachine->transition($workOrder, WorkOrderStatus::Assigned);

    expect($workOrder->fresh()->status)->toBe(WorkOrderStatus::Assigned)
        ->and(WorkOrderStatusHistory::query()->where('work_order_id', $workOrder->id)->count())->toBe(2)
        ->and(WorkOrderStatusHistory::query()
            ->where('work_order_id', $workOrder->id)
            ->where('from_status', WorkOrderStatus::Draft->value)
            ->where('to_status', WorkOrderStatus::Scheduled->value)
            ->exists())->toBeTrue();
});

it('rejects a transition that is not allowed', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $workOrder = WorkOrder::factory()->create();

    expect(fn () => app(WorkOrderStateMachine::class)->transition($workOrder, WorkOrderStatus::Completed))
        ->toThrow(InvalidTransitionException::class);

    expect($workOrder->fresh()->status)->toBe(WorkOrderStatus::Draft)
        ->and(WorkOrderStatusHistory::query()->where('work_order_id', $workOrder->id)->exists())->toBeFalse();
});

it('recalculates totals from billable, non-estimate items', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $workOrder = WorkOrder::factory()->create();
    $service = app(WorkOrderService::class);

    $service->addItem($workOrder, [
        'item_type' => 'SERVICE',
        'quantity' => 2,
        'unit_price' => 150.0,
        'description' => 'Labour',
    ]);

    $service->addItem($workOrder, [
        'item_type' => 'PART',
        'quantity' => 1,
        'unit_price' => 500.0,
        'tax_percent' => 10.0,
        'description' => 'Compressor',
    ]);

    $service->addItem($workOrder, [
        'item_type' => 'SERVICE',
        'quantity' => 1,
        'unit_price' => 999.0,
        'is_billable' => false,
        'description' => 'Warranty coverage',
    ]);

    expect((float) $workOrder->fresh()->estimated_total)->toBe(850.0);
});

it('cancels an open work order with a reason and a history row', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $workOrder = WorkOrder::factory()->scheduled()->create();

    app(WorkOrderService::class)->cancel($workOrder, 'Customer cancelled the visit.');

    $fresh = $workOrder->fresh();

    expect($fresh->status)->toBe(WorkOrderStatus::Cancelled)
        ->and($fresh->cancelled_at)->not->toBeNull()
        ->and($fresh->cancellation_reason)->toBe('Customer cancelled the visit.')
        ->and(WorkOrderStatusHistory::query()
            ->where('work_order_id', $workOrder->id)
            ->where('to_status', WorkOrderStatus::Cancelled->value)
            ->exists())->toBeTrue();
});
