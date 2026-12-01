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
        Schema::create('purchase_order_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->string('description', 255)->nullable();
            $this->quantity($table, 'quantity_ordered');
            $this->quantity($table, 'quantity_received')->default(0);
            $this->money($table, 'unit_cost');
            $this->money($table, 'discount_amount')->default(0);
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $this->percent($table, 'tax_percent')->default(0);
            $this->money($table, 'tax_amount')->default(0);
            $this->money($table, 'line_total')->default(0);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $this->timestamps6($table);

            $table->index(['tenant_id', 'purchase_order_id'], 'idx_poi_order');
            $table->index(['tenant_id', 'product_id'], 'idx_poi_product');

            $this->tenantFk($table, 'purchase_order_id', 'purchase_orders', 'fk_poi_order');
            $this->tenantFk($table, 'product_id', 'products', 'fk_poi_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_poi_variant');
            $this->tenantFk($table, 'tax_rate_id', 'tax_rates', 'fk_poi_tax');
        });

        $this->addCheck(
            'purchase_order_items',
            'chk_poi_qty',
            'quantity_ordered > 0 and quantity_received >= 0 and quantity_received <= quantity_ordered',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_order_items');
    }
};
