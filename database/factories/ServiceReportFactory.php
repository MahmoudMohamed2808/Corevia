<?php

namespace Database\Factories;

use App\Models\ServiceReport;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceReport>
 */
class ServiceReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'report_number' => 'SR-'.fake()->unique()->numerify('######'),
            'status' => 'DRAFT',
            'snapshot' => [
                'summary' => fake()->sentence(),
                'generated_at' => now()->toIso8601String(),
            ],
            'pdf_attachment_id' => null,
            'issued_at' => null,
            'created_by_membership_id' => null,
        ];
    }

    public function issued(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ISSUED',
            'issued_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'SENT',
            'issued_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
