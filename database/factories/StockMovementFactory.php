<?php

namespace Database\Factories;

use App\Enums\MovementType;
use App\Models\Product;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockMovement>
 */
class StockMovementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(6, 1, 200);
        $unitCost = fake()->randomFloat(4, 1, 500);

        return [
            'warehouse_id' => Warehouse::factory(),
            'location_id' => null,
            'product_id' => Product::factory(),
            'variant_id' => null,
            'movement_type' => MovementType::Receipt,
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'total_cost' => round($quantity * $unitCost, 4),
            'reference_type' => null,
            'reference_public_id' => null,
            'work_order_id' => null,
            'stock_transfer_id' => null,
            'stock_adjustment_id' => null,
            'occurred_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'notes' => fake()->optional()->sentence(),
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Record an outgoing stock movement.
     */
    public function issue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'movement_type' => MovementType::Issue,
            'quantity' => -abs((float) ($attributes['quantity'] ?? 1)),
        ]);
    }

    /**
     * Record a stock transfer outgoing leg.
     */
    public function transferOut(): static
    {
        return $this->state(fn (array $attributes): array => [
            'movement_type' => MovementType::TransferOut,
            'quantity' => -abs((float) ($attributes['quantity'] ?? 1)),
            'reference_type' => 'transfer',
            'stock_transfer_id' => StockTransfer::factory(),
        ]);
    }

    /**
     * Record a stock adjustment movement.
     */
    public function adjustment(): static
    {
        return $this->state(fn (array $attributes): array => [
            'movement_type' => MovementType::Adjustment,
            'reference_type' => 'adjustment',
            'stock_adjustment_id' => StockAdjustment::factory(),
        ]);
    }

    /**
     * Scope the movement to a warehouse location.
     */
    public function atLocation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'location_id' => WarehouseLocation::factory(),
        ]);
    }
}
