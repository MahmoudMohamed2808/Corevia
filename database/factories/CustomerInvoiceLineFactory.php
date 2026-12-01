<?php

namespace Database\Factories;

use App\Models\CustomerInvoice;
use App\Models\Product;
use App\Models\Service;
use App\Models\TaxRate;
use App\Models\WorkOrderItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerInvoiceLine>
 */
class CustomerInvoiceLineFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(6, 1, 5);
        $unitPrice = fake()->randomFloat(4, 50, 5000);
        $taxPercent = 14;
        $taxAmount = round($quantity * $unitPrice * $taxPercent / 100, 4);

        return [
            'customer_invoice_id' => CustomerInvoice::factory(),
            'line_type' => 'SERVICE',
            'service_id' => Service::factory(),
            'product_id' => null,
            'work_order_item_id' => null,
            'description' => fake()->sentence(),
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => 0,
            'tax_rate_id' => null,
            'tax_percent' => $taxPercent,
            'tax_amount' => $taxAmount,
            'line_total' => round($quantity * $unitPrice + $taxAmount, 4),
            'tax_code' => null,
            'sort_order' => 0,
        ];
    }

    /**
     * Bill a product instead of a service.
     */
    public function forProduct(): static
    {
        return $this->state(fn (array $attributes): array => [
            'line_type' => 'PRODUCT',
            'service_id' => null,
            'product_id' => Product::factory(),
        ]);
    }

    /**
     * Bill an item consumed on a work order.
     */
    public function forWorkOrderItem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'line_type' => 'WORK_ORDER_ITEM',
            'service_id' => null,
            'work_order_item_id' => WorkOrderItem::factory(),
        ]);
    }

    /**
     * Attach an explicit tax rate to the line.
     */
    public function withTaxRate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tax_rate_id' => TaxRate::factory(),
        ]);
    }

    /**
     * Build a tax-exempt line.
     */
    public function taxFree(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tax_percent' => 0,
            'tax_amount' => 0,
        ]);
    }
}
