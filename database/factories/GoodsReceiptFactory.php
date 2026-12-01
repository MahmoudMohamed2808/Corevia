<?php

namespace Database\Factories;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceipt>
 */
class GoodsReceiptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'receipt_number' => 'GRN-'.fake()->unique()->numerify('######'),
            'purchase_order_id' => PurchaseOrder::factory(),
            'warehouse_id' => Warehouse::factory(),
            'supplier_delivery_note' => fake()->optional()->numerify('DN-######'),
            'status' => 'DRAFT',
            'received_at' => null,
            'received_by_membership_id' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the receipt has been posted to stock.
     */
    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'POSTED',
            'received_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'received_by_membership_id' => TenantMembership::factory(),
        ]);
    }

    /**
     * Indicate that the receipt was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELLED',
        ]);
    }
}
