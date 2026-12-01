<?php

namespace Database\Factories;

use App\Models\Asset;
use App\Models\AssetLifecycleEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AssetLifecycleEvent>
 */
class AssetLifecycleEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'asset_id' => Asset::factory(),
            'event_type' => 'INSTALLED',
            'occurred_at' => fake()->dateTimeBetween('-3 years', 'now'),
            'from_customer_id' => null,
            'to_customer_id' => null,
            'from_site_id' => null,
            'to_site_id' => null,
            'notes' => fake()->sentence(),
            'created_by_membership_id' => null,
        ];
    }

    public function transferred(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => 'TRANSFERRED',
        ]);
    }

    public function ownershipChanged(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => 'OWNERSHIP_CHANGED',
        ]);
    }

    public function underRepair(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => 'UNDER_REPAIR',
        ]);
    }

    public function retired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => 'RETIRED',
        ]);
    }

    public function scrapped(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => 'SCRAPPED',
        ]);
    }
}
