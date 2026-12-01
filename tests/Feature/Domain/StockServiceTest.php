<?php

use App\Enums\MovementType;
use App\Exceptions\Domain\InsufficientStockException;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\Tenant;
use App\Models\Warehouse;
use App\Services\Inventory\StockService;

beforeEach(function (): void {
    $this->activateTenant(Tenant::factory()->create());
});

it('increases the stock balance when a receipt is posted', function (): void {
    $warehouse = Warehouse::factory()->create();
    $product = Product::factory()->create();

    $movement = app(StockService::class)->post([
        'warehouse_id' => $warehouse->id,
        'product_id' => $product->id,
        'movement_type' => MovementType::Receipt,
        'quantity' => 25.0,
        'unit_cost' => 12.5,
    ]);

    $balance = StockBalance::query()
        ->where('warehouse_id', $warehouse->id)
        ->where('product_id', $product->id)
        ->firstOrFail();

    expect((float) $balance->quantity)->toBe(25.0)
        ->and((float) $balance->reserved_quantity)->toBe(0.0)
        ->and((float) $movement->total_cost)->toBe(312.5)
        ->and(StockMovement::query()->count())->toBe(1);
});

it('rejects an outgoing movement when stock is insufficient', function (): void {
    $warehouse = Warehouse::factory()->create();
    $product = Product::factory()->create();
    $service = app(StockService::class);

    $service->post([
        'warehouse_id' => $warehouse->id,
        'product_id' => $product->id,
        'movement_type' => MovementType::Receipt,
        'quantity' => 5.0,
        'unit_cost' => 10.0,
    ]);

    expect(fn () => $service->post([
        'warehouse_id' => $warehouse->id,
        'product_id' => $product->id,
        'movement_type' => MovementType::Issue,
        'quantity' => -30.0,
        'unit_cost' => 10.0,
    ]))->toThrow(InsufficientStockException::class);

    $balance = StockBalance::query()
        ->where('warehouse_id', $warehouse->id)
        ->where('product_id', $product->id)
        ->firstOrFail();

    expect((float) $balance->quantity)->toBe(5.0)
        ->and(StockMovement::query()->count())->toBe(1);
});
