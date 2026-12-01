<?php

namespace Database\Factories;

use App\Models\Diagnosis;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Diagnosis>
 */
class DiagnosisFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'visit_id' => null,
            'asset_id' => null,
            'symptom' => fake()->sentence(),
            'root_cause' => fake()->sentence(),
            'severity' => 'MINOR',
            'is_confirmed' => false,
            'diagnosed_by_employee_id' => null,
        ];
    }

    public function major(): static
    {
        return $this->state(fn (array $attributes): array => [
            'severity' => 'MAJOR',
        ]);
    }

    public function critical(): static
    {
        return $this->state(fn (array $attributes): array => [
            'severity' => 'CRITICAL',
        ]);
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_confirmed' => true,
        ]);
    }
}
