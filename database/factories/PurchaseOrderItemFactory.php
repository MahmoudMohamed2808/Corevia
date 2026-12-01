<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrderItem>
 */
class PurchaseOrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(6, 1, 100);
        $unitCost = fake()->randomFloat(4, 1, 500);

        return [
            'purchase_order_id' => PurchaseOrder::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'description' => fake()->optional()->sentence(),
            'quantity_ordered' => $quantity,
            'quantity_received' => 0,
            'unit_cost' => $unitCost,
            'discount_amount' => 0,
            'tax_rate_id' => null,
            'tax_percent' => 14,
            'tax_amount' => round($quantity * $unitCost * 0.14, 4),
            'line_total' => round($quantity * $unitCost * 1.14, 4),
            'sort_order' => fake()->numberBetween(0, 20),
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
     * Mark the full ordered quantity as received.
     */
    public function fullyReceived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'quantity_received' => (float) ($attributes['quantity_ordered'] ?? 1),
        ]);
    }
}
