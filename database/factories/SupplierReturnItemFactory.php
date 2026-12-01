<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\SupplierReturn;
use App\Models\SupplierReturnItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierReturnItem>
 */
class SupplierReturnItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'supplier_return_id' => SupplierReturn::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity' => fake()->randomFloat(6, 1, 50),
            'unit_cost' => fake()->randomFloat(4, 1, 500),
            'stock_movement_id' => null,
        ];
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

    /**
     * Link the item to the stock movement it generated.
     */
    public function withMovement(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_movement_id' => StockMovement::factory(),
        ]);
    }
}
