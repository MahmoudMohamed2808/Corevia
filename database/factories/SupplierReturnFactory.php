<?php

namespace Database\Factories;

use App\Models\GoodsReceipt;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierReturn>
 */
class SupplierReturnFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'return_number' => 'SRET-'.fake()->unique()->numerify('######'),
            'supplier_id' => Supplier::factory(),
            'goods_receipt_id' => null,
            'warehouse_id' => Warehouse::factory(),
            'status' => 'DRAFT',
            'reason' => fake()->optional()->sentence(),
            'total' => fake()->randomFloat(4, 10, 1000),
            'returned_at' => null,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Link the return to the receipt the goods came from.
     */
    public function forReceipt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'goods_receipt_id' => GoodsReceipt::factory(),
        ]);
    }

    /**
     * Indicate that the return has been posted.
     */
    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'POSTED',
            'returned_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the return was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELLED',
        ]);
    }
}
