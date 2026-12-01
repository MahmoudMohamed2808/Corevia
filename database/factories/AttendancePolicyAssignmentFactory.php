<?php

namespace Database\Factories;

use App\Models\AttendancePolicy;
use App\Models\AttendancePolicyAssignment;
use App\Models\Branch;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendancePolicyAssignment>
 */
class AttendancePolicyAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attendance_policy_id' => AttendancePolicy::factory(),
            'branch_id' => Branch::factory(),
            'employee_id' => null,
            'effective_from' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'effective_until' => null,
            'created_at' => now(),
        ];
    }

    /**
     * Target a single employee instead of a branch (the two are mutually exclusive).
     */
    public function forEmployee(): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_id' => null,
            'employee_id' => Employee::factory(),
        ]);
    }

    public function tenantDefault(): static
    {
        return $this->state(fn (array $attributes): array => [
            'branch_id' => null,
            'employee_id' => null,
        ]);
    }

    public function ended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'effective_until' => now()->subWeek()->format('Y-m-d'),
        ]);
    }
}
