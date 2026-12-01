<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetWarranty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetWarranty>
 */
class AssetWarrantyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'warranty_type' => 'MANUFACTURER',
            'provider_name' => fake()->company(),
            'policy_number' => fake()->unique()->numerify('POL-######'),
            'starts_at' => fake()->dateTimeBetween('-2 years', '-1 year')?->format('Y-m-d'),
            'ends_at' => fake()->dateTimeBetween('now', '+2 years')?->format('Y-m-d'),
            'terms' => fake()->sentence(),
            'claim_phone' => fake()->phoneNumber(),
            'status' => 'ACTIVE',
        ];
    }

    public function extended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'warranty_type' => 'EXTENDED',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'EXPIRED',
            'starts_at' => fake()->dateTimeBetween('-4 years', '-3 years')?->format('Y-m-d'),
            'ends_at' => fake()->dateTimeBetween('-2 years', '-1 year')?->format('Y-m-d'),
        ]);
    }

    public function void(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'VOID',
        ]);
    }
}
