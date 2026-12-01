<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\Service;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderItem>
 */
class WorkOrderItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'item_type' => 'SERVICE',
            'service_id' => Service::factory(),
            'product_id' => null,
            'tax_rate_id' => null,
            'description' => fake()->sentence(4),
            'quantity' => fake()->randomFloat(6, 1, 4),
            'unit_price' => fake()->randomFloat(4, 50, 1000),
            'unit_cost' => fake()->randomFloat(4, 20, 500),
            'discount_amount' => 0,
            'tax_percent' => fake()->randomFloat(6, 0, 15),
            'tax_amount' => 0,
            'line_total' => fake()->randomFloat(4, 50, 1000),
            'is_estimate' => false,
            'is_billable' => true,
            'sort_order' => 0,
        ];
    }

    public function part(): static
    {
        return $this->state(fn (array $attributes): array => [
            'item_type' => 'PART',
            'service_id' => null,
            'product_id' => Product::factory(),
        ]);
    }

    public function labor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'item_type' => 'LABOR',
            'service_id' => null,
        ]);
    }

    public function estimate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_estimate' => true,
            'is_billable' => false,
        ]);
    }
}
