<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Service;
use App\Models\ServiceAvailabilityRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceAvailabilityRule>
 */
class ServiceAvailabilityRuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'service_id' => Service::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'open_time' => '08:00:00',
            'close_time' => '17:00:00',
            'slot_duration_minutes' => 60,
            'capacity_per_slot' => 1,
            'lead_time_hours' => 2,
            'max_advance_days' => 30,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the rule no longer applies.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
