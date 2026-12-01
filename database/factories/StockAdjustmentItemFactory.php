<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockAdjustmentItem>
 */
class StockAdjustmentItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stock_adjustment_id' => StockAdjustment::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity_delta' => fake()->randomFloat(6, -50, 50) ?: 1,
            'unit_cost' => fake()->randomFloat(4, 1, 500),
            'reason' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Record a negative adjustment (stock write-off).
     */
    public function decrease(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_delta' => -abs((float) ($attributes['quantity_delta'] ?? 1)),
        ]);
    }

    /**
     * Scope the item to a product variant.
     */
    public function forVariant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'variant_id' => ProductVariant::factory(),
        ]);
    }
}
