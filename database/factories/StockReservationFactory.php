<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockReservation;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockReservation>
 */
class StockReservationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Work orders belong to a separate phase; a raw id is used here.
            'work_order_id' => fake()->numberBetween(1, 1000),
            'warehouse_id' => Warehouse::factory(),
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity' => fake()->randomFloat(6, 1, 50),
            'status' => 'RESERVED',
            'expires_at' => fake()->optional()->dateTimeBetween('now', '+1 month'),
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Scope the reservation to a product variant.
     */
    public function forVariant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'variant_id' => ProductVariant::factory(),
        ]);
    }

    /**
     * Indicate that the reservation has been released.
     */
    public function released(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'RELEASED',
        ]);
    }

    /**
     * Indicate that the reserved stock was consumed.
     */
    public function consumed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CONSUMED',
        ]);
    }
}
