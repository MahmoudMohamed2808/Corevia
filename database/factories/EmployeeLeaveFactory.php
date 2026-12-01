<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeLeave;
use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeLeave>
 */
class EmployeeLeaveFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = fake()->dateTimeBetween('-1 month', '+1 month');

        return [
            'employee_id' => Employee::factory(),
            'leave_type' => 'ANNUAL',
            'starts_at' => $startsAt,
            'ends_at' => (clone $startsAt)->modify('+3 days'),
            'status' => 'PENDING',
            'reason' => fake()->optional()->sentence(),
            'approved_by_membership_id' => null,
            'approved_at' => null,
            'created_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'APPROVED',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => now(),
        ]);
    }

    public function sick(): static
    {
        return $this->state(fn (array $attributes): array => [
            'leave_type' => 'SICK',
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'REJECTED',
        ]);
    }
}
