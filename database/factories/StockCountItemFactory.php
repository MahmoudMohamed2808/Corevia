<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockCount;
use App\Models\StockCountItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockCountItem>
 */
class StockCountItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stock_count_id' => StockCount::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'location_id' => null,
            'expected_quantity' => fake()->randomFloat(6, 0, 100),
            'counted_quantity' => null,
            'variance_quantity' => null,
            'unit_cost' => fake()->randomFloat(4, 1, 500),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Record the physical count and derive the variance.
     */
    public function counted(?float $counted = null): static
    {
        return $this->state(function (array $attributes) use ($counted): array {
            $expected = (float) ($attributes['expected_quantity'] ?? 0);
            $counted ??= fake()->randomFloat(6, 0, 100);

            return [
                'counted_quantity' => $counted,
                'variance_quantity' => round($counted - $expected, 6),
            ];
        });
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
