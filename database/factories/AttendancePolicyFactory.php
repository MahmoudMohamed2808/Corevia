<?php

namespace Database\Factories;

use App\Models\AttendancePolicy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendancePolicy>
 */
class AttendancePolicyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'POLICY-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement([
                'Standard Office Policy',
                'Field Technician Policy',
                'Flexible Hours Policy',
            ]),
            'grace_period_minutes' => fake()->randomElement([0, 5, 10, 15]),
            'early_check_in_minutes' => fake()->randomElement([15, 30, 45]),
            'late_after_minutes' => fake()->randomElement([0, 15, 30]),
            'allow_offline_attendance' => true,
            'max_offline_age_minutes' => 1440,
            'require_location' => false,
            'max_location_accuracy_meters' => null,
            'auto_close_missing_checkout' => false,
            'is_active' => true,
            'created_at' => now(),
        ];
    }

    public function locationRequired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'require_location' => true,
            'max_location_accuracy_meters' => 100,
        ]);
    }

    public function onlineOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'allow_offline_attendance' => false,
            'max_offline_age_minutes' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
