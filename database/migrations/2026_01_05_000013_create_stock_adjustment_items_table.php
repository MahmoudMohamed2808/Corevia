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
        Schema::create('stock_adjustment_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('stock_adjustment_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->quantity($table, 'quantity_delta');
            $this->money($table, 'unit_cost')->default(0);
            $table->string('reason', 255)->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'stock_adjustment_id'], 'idx_sadi_adjustment');
            $table->index(['tenant_id', 'product_id'], 'idx_sadi_product');

            $this->tenantFk($table, 'stock_adjustment_id', 'stock_adjustments', 'fk_sadi_adjustment');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sadi_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sadi_variant');
        });

        $this->addCheck('stock_adjustment_items', 'chk_sadi_delta', 'quantity_delta <> 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_items');
    }
};
