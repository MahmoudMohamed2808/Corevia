<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\UnitOfMeasure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'product_category_id' => ProductCategory::factory(),
            'uom_id' => UnitOfMeasure::factory(),
            'tax_rate_id' => null,
            'sku' => 'SKU-'.fake()->unique()->numerify('######'),
            'barcode' => fake()->optional()->numerify('############'),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'product_type' => 'PART',
            'manufacturer_id' => null,
            'cost_price' => fake()->randomFloat(4, 1, 500),
            'selling_price' => fake()->randomFloat(4, 10, 1000),
            'is_stockable' => true,
            'is_serialized' => false,
            'reorder_level' => fake()->randomFloat(6, 1, 50),
            'reorder_quantity' => fake()->randomFloat(6, 5, 100),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that each unit carries its own serial number.
     */
    public function serialized(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_serialized' => true,
        ]);
    }

    /**
     * Indicate that the product is not tracked in stock.
     */
    public function nonStockable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_stockable' => false,
        ]);
    }

    /**
     * Indicate that the product is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
