<?php

namespace Database\Factories;

use App\Models\StockTransfer;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockTransfer>
 */
class StockTransferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transfer_number' => 'TRF-'.fake()->unique()->numerify('######'),
            'from_warehouse_id' => Warehouse::factory(),
            'to_warehouse_id' => Warehouse::factory(),
            'status' => 'DRAFT',
            'requested_by_membership_id' => TenantMembership::factory(),
            'approved_by_membership_id' => null,
            'requested_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'approved_at' => null,
            'completed_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the transfer has been approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'APPROVED',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the transfer has been completed.
     */
    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'COMPLETED',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => fake()->dateTimeBetween('-2 weeks', '-1 week'),
            'completed_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the transfer was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELLED',
        ]);
    }
}
