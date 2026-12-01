<?php

namespace Database\Factories;

use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlanFeature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanFeature>
 */
class PlanFeatureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'feature_id' => Feature::factory(),
            'is_enabled' => true,
            'limit_value' => fake()->randomFloat(4, 1, 100),
        ];
    }

    /**
     * Indicate that the feature is disabled for this plan.
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_enabled' => false,
        ]);
    }

    /**
     * Indicate that the feature has no limit (null limit_value).
     */
    public function unlimited(): static
    {
        return $this->state(fn (array $attributes): array => [
            'limit_value' => null,
        ]);
    }
}
