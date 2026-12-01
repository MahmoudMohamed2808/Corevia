<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseRequestItem>
 */
class PurchaseRequestItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'purchase_request_id' => PurchaseRequest::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity' => fake()->randomFloat(6, 1, 100),
            'estimated_unit_price' => fake()->randomFloat(4, 1, 500),
            'supplier_id' => null,
            'notes' => fake()->optional()->sentence(),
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
     * Assign a preferred supplier to the item.
     */
    public function withSupplier(): static
    {
        return $this->state(fn (array $attributes): array => [
            'supplier_id' => Supplier::factory(),
        ]);
    }
}
