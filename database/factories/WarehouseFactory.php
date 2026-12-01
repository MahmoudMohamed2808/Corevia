<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Warehouse>
 */
class WarehouseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'code' => 'WH-'.fake()->unique()->numerify('###'),
            'name' => 'مخزن '.fake()->city(),
            'warehouse_type' => 'BRANCH',
            'address' => fake()->optional()->address(),
            'is_default' => false,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that this is the tenant's default warehouse.
     */
    public function default(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
        ]);
    }

    /**
     * Indicate that the warehouse is a mobile van stock.
     */
    public function van(): static
    {
        return $this->state(fn (array $attributes): array => [
            'warehouse_type' => 'VAN',
        ]);
    }

    /**
     * Indicate that the warehouse is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
