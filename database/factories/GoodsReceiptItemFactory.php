<?php

namespace Database\Factories;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\PurchaseOrderItem;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceiptItem>
 */
class GoodsReceiptItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'goods_receipt_id' => GoodsReceipt::factory(),
            'purchase_order_item_id' => null,
            'product_id' => Product::factory(),
            'variant_id' => null,
            'quantity_received' => fake()->randomFloat(6, 1, 100),
            'unit_cost' => fake()->randomFloat(4, 1, 500),
            'stock_movement_id' => null,
        ];
    }

    /**
     * Link the receipt line to its purchase order line.
     */
    public function forOrderItem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'purchase_order_item_id' => PurchaseOrderItem::factory(),
        ]);
    }

    /**
     * Scope the item to a product variant.
     */
    public function forVariant(): static
    {
        return $this->state(fn (array $attributes): array => [
            'variant_id' => ProductVariant::factory(),
        ]);
    }

    /**
     * Link the item to the stock movement it generated.
     */
    public function withMovement(): static
    {
        return $this->state(fn (array $attributes): array => [
            'stock_movement_id' => StockMovement::factory(),
        ]);
    }
}
