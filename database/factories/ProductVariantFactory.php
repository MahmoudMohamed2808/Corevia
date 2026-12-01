<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductVariant>
 */
class ProductVariantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'sku' => 'VAR-'.fake()->unique()->numerify('######'),
            'barcode' => fake()->optional()->numerify('############'),
            'name' => fake()->randomElement(['أحمر', 'أزرق', 'أسود', 'صغير', 'كبير']),
            'attributes' => ['color' => fake()->colorName()],
            'cost_price' => fake()->randomFloat(4, 1, 500),
            'selling_price' => fake()->randomFloat(4, 10, 1000),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the variant is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
