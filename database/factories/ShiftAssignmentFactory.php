<?php

namespace Database\Factories;

use App\Enums\ShiftStatus;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftAssignment>
 */
class ShiftAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('-1 month', '+1 month');
        $endsAt = (clone $startsAt)->modify('+8 hours');

        return [
            'employee_id' => Employee::factory(),
            'branch_id' => Branch::factory(),
            'shift_template_id' => null,
            'employee_work_schedule_id' => null,
            'shift_date' => $startsAt->format('Y-m-d'),
            'timezone' => 'Africa/Cairo',
            'local_start_at' => $startsAt,
            'local_end_at' => $endsAt,
            'scheduled_start_at' => $startsAt,
            'scheduled_end_at' => $endsAt,
            'planned_break_minutes' => 30,
            'status' => ShiftStatus::Scheduled,
            'assigned_by_membership_id' => null,
            'assigned_at' => now(),
            'notes' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShiftStatus::Confirmed,
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShiftStatus::Completed,
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ShiftStatus::Cancelled,
        ]);
    }
}
