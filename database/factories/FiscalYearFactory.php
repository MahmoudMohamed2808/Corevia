<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FiscalYear>
 */
class FiscalYearFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $year = fake()->numberBetween(2020, 2030);

        return [
            'name' => 'السنة المالية '.$year,
            'starts_on' => sprintf('%d-01-01', $year),
            'ends_on' => sprintf('%d-12-31', $year),
            'status' => 'OPEN',
            'closed_at' => null,
            'closed_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the fiscal year has been closed.
     */
    public function closed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CLOSED',
            'closed_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
