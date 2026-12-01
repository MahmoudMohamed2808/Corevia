<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockBalance;
use App\Models\Warehouse;
use App\Models\WarehouseLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockBalance>
 */
class StockBalanceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'warehouse_id' => Warehouse::factory(),
            'location_id' => null,
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity' => fake()->randomFloat(6, 0, 500),
            'reserved_quantity' => 0,
            'last_movement_at' => fake()->optional()->dateTimeBetween('-1 month', 'now'),
        ];
    }

    /**
     * Scope the balance to a warehouse location.
     */
    public function atLocation(): static
    {
        return $this->state(fn (array $attributes): array => [
            'location_id' => WarehouseLocation::factory(),
        ]);
    }

    /**
     * Scope the balance to a product variant.
     */
    public function forVariant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'variant_id' => ProductVariant::factory(),
        ]);
    }

    /**
     * Mark part of the balance as reserved.
     */
    public function reserved(): static
    {
        return $this->state(function (array $attributes): array {
            $quantity = (float) ($attributes['quantity'] ?? 100);

            return [
                'reserved_quantity' => round($quantity / 2, 6),
            ];
        });
    }
}
