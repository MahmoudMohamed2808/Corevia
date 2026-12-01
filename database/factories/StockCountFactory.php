<?php

namespace Database\Factories;

use App\Models\StockCount;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StockCount>
 */
class StockCountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'count_number' => 'CNT-'.fake()->unique()->numerify('######'),
            'warehouse_id' => Warehouse::factory(),
            'scope' => 'FULL',
            'status' => 'DRAFT',
            'started_at' => null,
            'completed_at' => null,
            'posted_by_membership_id' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that counting is in progress.
     */
    public function counting(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'COUNTING',
            'started_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the count has been reviewed and posted.
     */
    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'POSTED',
            'started_at' => fake()->dateTimeBetween('-2 weeks', '-1 week'),
            'completed_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'posted_by_membership_id' => TenantMembership::factory(),
        ]);
    }

    /**
     * Limit the count to a cycle count of selected items.
     */
    public function cycle(): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope' => 'CYCLE',
        ]);
    }
}
