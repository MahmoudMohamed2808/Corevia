<?php

namespace Database\Factories;

use App\Models\Plan;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Plan>
 */
class PlanFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->randomElement(['الباقة الأساسية', 'الباقة الاحترافية', 'باقة المؤسسات']),
            'description' => fake()->sentence(),
            'trial_days' => 0,
            'is_public' => true,
            'is_active' => true,
            'sort_order' => fake()->numberBetween(0, 100),
        ];
    }

    /**
     * Indicate that the plan is not publicly listed.
     */
    public function notPublic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_public' => false,
        ]);
    }

    /**
     * Indicate that the plan is no longer sold.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Set the length of the trial period in days.
     */
    public function withTrialDays(int $days): static
    {
        return $this->state(fn (array $attributes): array => [
            'trial_days' => $days,
        ]);
    }
}
