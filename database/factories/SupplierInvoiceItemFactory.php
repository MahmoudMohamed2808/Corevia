<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\PurchaseOrderItem;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplierInvoiceItem>
 */
class SupplierInvoiceItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $quantity = fake()->randomFloat(6, 1, 100);
        $unitCost = fake()->randomFloat(4, 1, 500);

        return [
            'supplier_invoice_id' => SupplierInvoice::factory(),
            'purchase_order_item_id' => null,
            'product_id' => null,
            'description' => fake()->words(3, true),
            'quantity' => $quantity,
            'unit_cost' => $unitCost,
            'tax_percent' => 14,
            'tax_amount' => round($quantity * $unitCost * 0.14, 4),
            'line_total' => round($quantity * $unitCost * 1.14, 4),
        ];
    }

    /**
     * Link the line to a purchase order line for three-way matching.
     */
    public function forOrderItem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_item_id' => PurchaseOrderItem::factory(),
        ]);
    }

    /**
     * Associate the line with a catalog product.
     */
    public function withProduct(): static
    {
        return $this->state(fn (array $attributes): array => [
            'product_id' => Product::factory(),
        ]);
    }
}
