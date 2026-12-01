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
        Schema::create('supplier_return_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('supplier_return_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->quantity($table, 'quantity');
            $this->money($table, 'unit_cost')->default(0);
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'supplier_return_id'], 'idx_sreti_return');

            $this->tenantFk($table, 'supplier_return_id', 'supplier_returns', 'fk_sreti_return');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sreti_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sreti_variant');
            $this->tenantFk($table, 'stock_movement_id', 'stock_movements', 'fk_sreti_movement');
        });

        $this->addCheck('supplier_return_items', 'chk_sreti_qty', 'quantity > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_return_items');
    }
};
