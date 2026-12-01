<?php

namespace Database\Factories;

use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetModel>
 */
class AssetModelFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manufacturer_id' => Manufacturer::factory(),
            'asset_category_id' => null,
            'model_number' => fake()->unique()->bothify('MDL-###??'),
            'name' => fake()->unique()->word(),
            'expected_life_months' => fake()->numberBetween(24, 120),
            'warranty_months' => fake()->numberBetween(6, 36),
            'specs' => [
                'voltage' => '220V',
                'frequency' => '50Hz',
            ],
            'is_active' => true,
        ];
    }

    public function inCategory(AssetCategory $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'asset_category_id' => $category->getKey(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
