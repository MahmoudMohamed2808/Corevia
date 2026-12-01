<?php

namespace Database\Factories;

use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SavedReport>
 */
class SavedReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->sentence(3),
            'report_key' => 'invoices_summary',
            'filters' => ['status' => 'PAID'],
            'is_shared' => false,
            'created_by_membership_id' => TenantMembership::factory(),
        ];
    }

    /**
     * Indicate that other members can use the report.
     */
    public function shared(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_shared' => true,
        ]);
    }
}
