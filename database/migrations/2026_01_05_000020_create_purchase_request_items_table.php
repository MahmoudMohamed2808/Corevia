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
        Schema::create('purchase_request_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('purchase_request_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->quantity($table, 'quantity');
            $this->money($table, 'estimated_unit_price', true);
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->string('notes', 255)->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'purchase_request_id'], 'idx_pri_request');
            $table->index(['tenant_id', 'product_id'], 'idx_pri_product');

            $this->tenantFk($table, 'purchase_request_id', 'purchase_requests', 'fk_pri_request');
            $this->tenantFk($table, 'product_id', 'products', 'fk_pri_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_pri_variant');
            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_pri_supplier');
        });

        $this->addCheck('purchase_request_items', 'chk_pri_qty', 'quantity > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_request_items');
    }
};
