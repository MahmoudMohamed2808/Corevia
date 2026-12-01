<?php

namespace Database\Factories;

use App\Models\Branch;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CostCenter>
 */
class CostCenterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'code' => 'CC-'.fake()->unique()->numerify('###'),
            'name' => fake()->randomElement(['الإدارة', 'الورشة', 'المبيعات', 'المستودع']),
            'is_active' => true,
        ];
    }

    /**
     * Scope the cost center to a branch.
     */
    public function forBranch(): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_id' => Branch::factory(),
        ]);
    }

    /**
     * Indicate that the cost center is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
