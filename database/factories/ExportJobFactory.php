<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExportJob>
 */
class ExportJobFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'requested_by_membership_id' => TenantMembership::factory(),
            'report_key' => 'invoices_summary',
            'format' => fake()->randomElement(['csv', 'xlsx', 'pdf']),
            'filters' => ['status' => 'PAID'],
            'status' => 'QUEUED',
            'rows_count' => null,
            'file_attachment_id' => null,
            'error_message' => null,
            'started_at' => null,
            'completed_at' => null,
            'expires_at' => null,
        ];
    }

    /**
     * Indicate that the export finished successfully.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'COMPLETED',
            'rows_count' => fake()->numberBetween(1, 5000),
            'file_attachment_id' => Attachment::factory(),
            'started_at' => fake()->dateTimeBetween('-1 day', '-1 hour'),
            'completed_at' => fake()->dateTimeBetween('-1 hour', 'now'),
            'expires_at' => fake()->dateTimeBetween('+1 week', '+1 month'),
        ]);
    }

    /**
     * Indicate that the export failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'FAILED',
            'error_message' => fake()->sentence(),
        ]);
    }
}
