<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\RepairAction;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RepairAction>
 */
class RepairActionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'diagnosis_id' => null,
            'action_type' => 'REPAIR',
            'description' => fake()->sentence(),
            'performed_by_employee_id' => Employee::factory(),
            'performed_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'result' => 'FIXED',
        ];
    }

    public function replace(): static
    {
        return $this->state(fn (array $attributes): array => [
            'action_type' => 'REPLACE',
        ]);
    }

    public function adjust(): static
    {
        return $this->state(fn (array $attributes): array => [
            'action_type' => 'ADJUST',
        ]);
    }

    public function notFixed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'result' => 'NOT_FIXED',
        ]);
    }
}
