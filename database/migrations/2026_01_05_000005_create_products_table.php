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
        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('product_category_id')->nullable();
            $table->unsignedBigInteger('uom_id')->nullable();
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $table->string('sku', 80);
            $table->string('barcode', 100)->nullable();
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->string('product_type', 20)->default('PART');
            $table->unsignedBigInteger('manufacturer_id')->nullable();
            $this->money($table, 'cost_price')->default(0);
            $this->money($table, 'selling_price')->default(0);
            $table->boolean('is_stockable')->default(true);
            $table->boolean('is_serialized')->default(false);
            $this->quantity($table, 'reorder_level', true);
            $this->quantity($table, 'reorder_quantity', true);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'sku', 80);

            $table->unique(['tenant_id', 'public_id'], 'uq_products_public_id');
            $table->unique(['tenant_id', 'sku_active'], 'uq_products_sku');
            $table->index(['tenant_id', 'barcode'], 'idx_products_barcode');
            $table->index(['tenant_id', 'product_category_id', 'is_active'], 'idx_products_category');
            $table->index(['tenant_id', 'name'], 'idx_products_name');
            $table->index(['tenant_id', 'tax_rate_id'], 'idx_products_tax');

            $this->tenantFk($table, 'product_category_id', 'product_categories', 'fk_products_category');
            $this->tenantFk($table, 'uom_id', 'units_of_measure', 'fk_products_uom');
            $this->tenantFk($table, 'tax_rate_id', 'tax_rates', 'fk_products_tax');
            $this->tenantFk($table, 'manufacturer_id', 'manufacturers', 'fk_products_manufacturer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
