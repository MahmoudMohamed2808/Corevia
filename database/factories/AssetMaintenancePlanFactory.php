<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetMaintenancePlan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetMaintenancePlan>
 */
class AssetMaintenancePlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'service_id' => null,
            'name' => fake()->unique()->word().' maintenance',
            'interval_type' => 'MONTHS',
            'interval_value' => fake()->numberBetween(1, 12),
            'last_performed_at' => null,
            'next_due_at' => fake()->dateTimeBetween('now', '+1 year')?->format('Y-m-d'),
            'auto_create_work_order' => true,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function weekly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'interval_type' => 'WEEKS',
        ]);
    }

    public function yearly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'interval_type' => 'YEARS',
            'interval_value' => 1,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
            'auto_create_work_order' => false,
        ]);
    }
}
