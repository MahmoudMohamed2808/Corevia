<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\WorkLog;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkLog>
 */
class WorkLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'visit_id' => null,
            'employee_id' => Employee::factory(),
            'category' => 'LABOR',
            'started_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'ended_at' => null,
            'duration_minutes' => fake()->numberBetween(15, 240),
            'description' => fake()->sentence(),
            'is_billable' => true,
            'source' => 'ONLINE',
            'sync_operation_id' => null,
            'client_occurred_at' => null,
        ];
    }

    public function travel(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => 'TRAVEL',
        ]);
    }

    public function diagnosis(): static
    {
        return $this->state(fn (array $attributes): array => [
            'category' => 'DIAGNOSIS',
        ]);
    }

    public function offline(): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => 'OFFLINE',
            'client_occurred_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    public function nonBillable(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_billable' => false,
        ]);
    }
}
