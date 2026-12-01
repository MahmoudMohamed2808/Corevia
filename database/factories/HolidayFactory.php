<?php

namespace Database\Factories;

use App\Models\Holiday;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Holiday>
 */
class HolidayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'name' => fake()->randomElement([
                'New Year’s Day',
                'Eid al-Fitr',
                'Eid al-Adha',
                'National Day',
                'Labour Day',
            ]),
            'holiday_date' => fake()->dateTimeBetween('-1 year', '+1 year')->format('Y-m-d'),
            'is_paid' => true,
            'created_at' => now(),
        ];
    }

    public function unpaid(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_paid' => false,
        ]);
    }
}
