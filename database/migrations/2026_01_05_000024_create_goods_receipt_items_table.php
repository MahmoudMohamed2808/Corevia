<?php

use App\Support\Migrations\UsesFieldOpsSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use UsesFieldOpsSchema;

    public function up(): void
    {
        Schema::create('goods_receipt_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('goods_receipt_id');
            $table->unsignedBigInteger('purchase_order_item_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->quantity($table, 'quantity_received');
            $this->money($table, 'unit_cost');
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'goods_receipt_id'], 'idx_gri_receipt');
            $table->index(['tenant_id', 'product_id'], 'idx_gri_product');

            $this->tenantFk($table, 'goods_receipt_id', 'goods_receipts', 'fk_gri_receipt');
            $this->tenantFk($table, 'purchase_order_item_id', 'purchase_order_items', 'fk_gri_po_item');
            $this->tenantFk($table, 'product_id', 'products', 'fk_gri_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_gri_variant');
            $this->tenantFk($table, 'stock_movement_id', 'stock_movements', 'fk_gri_movement');
        });

        $this->addCheck('goods_receipt_items', 'chk_gri_qty', 'quantity_received > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipt_items');
    }
};
