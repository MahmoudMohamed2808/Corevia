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
        Schema::create('work_order_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->string('item_type', 20);
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $table->string('description', 255);
            $this->quantity($table, 'quantity')->default(1);
            $this->money($table, 'unit_price')->default(0);
            $this->money($table, 'unit_cost', true);
            $this->money($table, 'discount_amount')->default(0);
            $this->percent($table, 'tax_percent')->default(0);
            $this->money($table, 'tax_amount')->default(0);
            $this->money($table, 'line_total')->default(0);
            $table->boolean('is_estimate')->default(false);
            $table->boolean('is_billable')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'work_order_id'], 'idx_woi_wo');
            $table->index(['tenant_id', 'service_id'], 'idx_woi_service');
            $table->index(['tenant_id', 'product_id'], 'idx_woi_product');
            $table->index(['tenant_id', 'item_type'], 'idx_woi_type');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_woi_wo');
            $this->tenantFk($table, 'service_id', 'services', 'fk_woi_service');
            $this->tenantFk($table, 'tax_rate_id', 'tax_rates', 'fk_woi_tax');
            // product_id intentionally has no FK until Part 9 creates products.
        });

        $this->addCheck('work_order_items', 'chk_woi_qty', 'quantity > 0');
        $this->addCheck(
            'work_order_items',
            'chk_woi_amounts',
            'unit_price >= 0 and discount_amount >= 0 and tax_amount >= 0',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_items');
    }
};
