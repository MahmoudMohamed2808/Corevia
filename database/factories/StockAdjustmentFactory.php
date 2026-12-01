<?php

namespace Database\Factories;

use App\Models\StockAdjustment;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockAdjustment>
 */
class StockAdjustmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'adjustment_number' => 'ADJ-'.fake()->unique()->numerify('######'),
            'warehouse_id' => Warehouse::factory(),
            'reason_code' => fake()->randomElement(['DAMAGE', 'LOSS', 'COUNT_CORRECTION', 'EXPIRY', 'OTHER']),
            'status' => 'DRAFT',
            'notes' => fake()->optional()->sentence(),
            'created_by_membership_id' => TenantMembership::factory(),
            'posted_by_membership_id' => null,
            'posted_at' => null,
        ];
    }

    /**
     * Indicate that the adjustment has been posted.
     */
    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'POSTED',
            'posted_by_membership_id' => TenantMembership::factory(),
            'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the adjustment was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELLED',
        ]);
    }
}
