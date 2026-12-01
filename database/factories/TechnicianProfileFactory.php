<?php

namespace Database\Factories;

use App\Enums\AvailabilityStatus;
use App\Models\Employee;
use App\Models\TechnicianProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TechnicianProfile>
 */
class TechnicianProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'technician_code' => 'TECH-'.fake()->unique()->numerify('####'),
            'can_receive_assignments' => true,
            'availability_status' => AvailabilityStatus::Available,
            'max_open_jobs' => fake()->numberBetween(3, 12),
            'service_radius_km' => fake()->randomFloat(2, 5, 80),
            'notes' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }

    public function busy(): static
    {
        return $this->state(fn (array $attributes): array => [
            'availability_status' => AvailabilityStatus::Busy,
        ]);
    }

    public function unavailable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'availability_status' => AvailabilityStatus::Unavailable,
            'can_receive_assignments' => false,
        ]);
    }

    public function onLeave(): static
    {
        return $this->state(fn (array $attributes): array => [
            'availability_status' => AvailabilityStatus::OnLeave,
            'can_receive_assignments' => false,
        ]);
    }
}
