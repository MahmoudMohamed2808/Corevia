<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransferItem>
 */
class StockTransferItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'stock_transfer_id' => StockTransfer::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity_requested' => fake()->randomFloat(6, 1, 100),
            'quantity_shipped' => 0,
            'quantity_received' => 0,
            'unit_cost' => fake()->randomFloat(4, 1, 500),
        ];
    }

    /**
     * Indicate that the item has been shipped.
     */
    public function shipped(): static
    {
        return $this->state(function (array $attributes): array {
            $requested = (float) ($attributes['quantity_requested'] ?? 1);

            return [
                'quantity_shipped' => $requested,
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
