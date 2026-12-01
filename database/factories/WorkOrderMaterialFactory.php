<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WorkOrderMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderMaterial>
 */
class WorkOrderMaterialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Work orders and visits belong to separate phases; a raw id is used here.
            'work_order_id' => fake()->numberBetween(1, 1000),
            'visit_id' => null,
            'product_id' => Product::factory(),
            'variant_id' => null,
            'warehouse_id' => Warehouse::factory(),
            'quantity' => fake()->randomFloat(6, 1, 20),
            'unit_cost' => fake()->randomFloat(4, 1, 500),
            'unit_price' => fake()->randomFloat(4, 10, 1000),
            'source' => 'STOCK',
            'stock_movement_id' => null,
            'is_returned' => false,
            'returned_quantity' => 0,
            'created_by_employee_id' => null,
        ];
    }

    /**
     * Link the material to its stock movement.
     */
    public function withMovement(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_movement_id' => StockMovement::factory(),
        ]);
    }

    /**
     * Mark the material as returned to stock.
     */
    public function returned(): static
    {
        return $this->state(function (array $attributes): array {
            $quantity = (float) ($attributes['quantity'] ?? 1);

            return [
                'is_returned' => true,
                'returned_quantity' => $quantity,
            ];
        });
    }

    /**
     * Record who issued the material.
     */
    public function createdBy(Employee $employee): static
    {
        return $this->state(fn (array $attributes): array => [
            'created_by_employee_id' => $employee->id,
        ]);
    }
}
