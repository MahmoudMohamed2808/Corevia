<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderAssignment>
 */
class WorkOrderAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'employee_id' => Employee::factory(),
            'assignment_role' => 'LEAD',
            'status' => 'ASSIGNED',
            'assigned_by_membership_id' => null,
            'assigned_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'responded_at' => null,
            'ended_at' => null,
            'notes' => null,
        ];
    }

    public function assistant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'assignment_role' => 'ASSISTANT',
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ACCEPTED',
            'responded_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    public function declined(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'DECLINED',
            'responded_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'COMPLETED',
            'ended_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }
}
