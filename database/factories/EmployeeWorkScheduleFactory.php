<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Employee;
use App\Models\EmployeeWorkSchedule;
use App\Models\WorkScheduleTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeWorkSchedule>
 */
class EmployeeWorkScheduleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'work_schedule_template_id' => WorkScheduleTemplate::factory(),
            'branch_id' => Branch::factory(),
            'effective_from' => fake()->dateTimeBetween('-6 months', 'now')->format('Y-m-d'),
            'effective_until' => null,
            'assigned_by_membership_id' => null,
            'created_at' => now(),
        ];
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'effective_until' => now()->subWeek()->format('Y-m-d'),
        ]);
    }
}
