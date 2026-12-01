<?php

namespace Database\Factories;

use App\Models\Currency;
use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierInvoice>
 */
class SupplierInvoiceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(4, 100, 10000);
        $taxTotal = round($subtotal * 0.14, 4);
        $total = round($subtotal + $taxTotal, 4);

        return [
            'supplier_id' => Supplier::factory(),
            'purchase_order_id' => null,
            'goods_receipt_id' => null,
            'supplier_invoice_number' => 'SI-'.fake()->unique()->numerify('######'),
            'internal_number' => 'SIN-'.fake()->unique()->numerify('######'),
            'currency_id' => Currency::factory(),
            'exchange_rate' => 1,
            'issue_date' => fake()->date('Y-m-d', 'now'),
            'due_date' => fake()->optional()->date('Y-m-d', '+1 month'),
            'subtotal' => $subtotal,
            'tax_total' => $taxTotal,
            'total' => $total,
            'paid_amount' => 0,
            'balance' => $total,
            'status' => 'DRAFT',
            'match_status' => 'PENDING',
            'variance_amount' => null,
            'notes' => fake()->optional()->sentence(),
            'posted_at' => null,
        ];
    }

    /**
     * Link the invoice to the purchase order it bills.
     */
    public function forOrder(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_id' => PurchaseOrder::factory(),
        ]);
    }

    /**
     * Link the invoice to the receipt it was raised against.
     */
    public function forReceipt(): static
    {
        return $this->state(fn (array $attributes): array => [
            'goods_receipt_id' => GoodsReceipt::factory(),
        ]);
    }

    /**
     * Indicate that the invoice has been posted.
     */
    public function posted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'POSTED',
            'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the invoice has been fully paid.
     */
    public function paid(): static
    {
        return $this->state(function (array $attributes): array {
            $total = (float) ($attributes['total'] ?? 100);

            return [
                'status' => 'PAID',
                'paid_amount' => $total,
                'balance' => 0,
                'posted_at' => fake()->dateTimeBetween('-1 week', 'now'),
            ];
        });
    }

    /**
     * Indicate that the three-way match succeeded.
     */
    public function matched(): static
    {
        return $this->state(fn (array $attributes): array => [
            'match_status' => 'MATCHED',
        ]);
    }
}
