<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\WorkOrder;
use App\Models\WorkOrderCompletion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderCompletion>
 */
class WorkOrderCompletionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'completed_by_employee_id' => Employee::factory(),
            'completed_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'work_summary' => fake()->paragraph(),
            'first_time_fix' => true,
            'customer_rating' => fake()->numberBetween(4, 5),
            'customer_rating_note' => null,
            'follow_up_required' => false,
            'follow_up_reason' => null,
        ];
    }

    public function followUpRequired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'follow_up_required' => true,
            'follow_up_reason' => fake()->sentence(),
        ]);
    }

    public function lowRating(): static
    {
        return $this->state(fn (array $attributes): array => [
            'customer_rating' => fake()->numberBetween(1, 2),
            'first_time_fix' => false,
            'customer_rating_note' => fake()->sentence(),
        ]);
    }

    public function repeatVisit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'first_time_fix' => false,
        ]);
    }
}
