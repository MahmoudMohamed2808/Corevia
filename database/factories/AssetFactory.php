<?php

namespace Database\Factories;

use App\Enums\AssetStatus;
use App\Enums\OwnershipType;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetModel;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_code' => 'AST-'.fake()->unique()->numerify('######'),
            'customer_id' => Customer::factory(),
            'customer_site_id' => null,
            'asset_category_id' => null,
            'asset_model_id' => null,
            'serial_number' => fake()->unique()->numerify('SN-##########'),
            'name' => fake()->unique()->words(2, true),
            'ownership' => OwnershipType::Customer,
            'location_note' => null,
            'installed_at' => fake()->dateTimeBetween('-3 years', '-1 month')?->format('Y-m-d'),
            'purchased_at' => fake()->dateTimeBetween('-4 years', '-1 year')?->format('Y-m-d'),
            'purchase_cost' => fake()->randomFloat(4, 500, 20000),
            'warranty_starts_at' => fake()->dateTimeBetween('-2 years', '-1 year')?->format('Y-m-d'),
            'warranty_ends_at' => fake()->dateTimeBetween('now', '+2 years')?->format('Y-m-d'),
            'expected_life_months' => fake()->numberBetween(24, 120),
            'status' => AssetStatus::Active,
            'qr_token' => null,
            'notes' => null,
        ];
    }

    public function underRepair(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AssetStatus::UnderRepair,
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AssetStatus::Retired,
        ]);
    }

    public function leased(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ownership' => OwnershipType::Leased,
        ]);
    }

    public function withModel(AssetModel $model): static
    {
        return $this->state(fn (array $attributes): array => [
            'asset_model_id' => $model->getKey(),
        ]);
    }

    public function withCategory(AssetCategory $category): static
    {
        return $this->state(fn (array $attributes): array => [
            'asset_category_id' => $category->getKey(),
        ]);
    }
}
