<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Currency;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Models\TenantMembership;
use App\Models\Warehouse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PurchaseOrder>
 */
class PurchaseOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(4, 100, 10000);
        $discountTotal = fake()->randomFloat(4, 0, 50);
        $taxTotal = round($subtotal * 0.14, 4);

        return [
            'order_number' => 'PO-'.fake()->unique()->numerify('######'),
            'supplier_id' => Supplier::factory(),
            'branch_id' => Branch::factory(),
            'warehouse_id' => Warehouse::factory(),
            'purchase_request_id' => null,
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'status' => 'DRAFT',
            'order_date' => fake()->date('Y-m-d', 'now'),
            'expected_date' => fake()->optional()->date('Y-m-d', '+1 month'),
            'subtotal' => $subtotal,
            'discount_total' => $discountTotal,
            'tax_total' => $taxTotal,
            'total' => round($subtotal - $discountTotal + $taxTotal, 4),
            'notes' => fake()->optional()->sentence(),
            'approved_by_membership_id' => null,
            'approved_at' => null,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Link the order to the request it originated from.
     */
    public function fromRequest(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_request_id' => PurchaseRequest::factory(),
        ]);
    }

    /**
     * Indicate that the order was sent to the supplier.
     */
    public function sent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'SENT',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the order has been fully received.
     */
    public function received(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'RECEIVED',
            'approved_by_membership_id' => TenantMembership::factory(),
            'approved_at' => fake()->dateTimeBetween('-2 weeks', '-1 week'),
        ]);
    }
}
