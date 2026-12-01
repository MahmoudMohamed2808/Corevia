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
        Schema::create('product_variants', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('product_id');
            $table->string('sku', 80);
            $table->string('barcode', 100)->nullable();
            $table->string('name', 150)->nullable();
            $table->json('attributes')->nullable();
            $this->money($table, 'cost_price', true);
            $this->money($table, 'selling_price', true);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'sku', 80);

            $table->unique(['tenant_id', 'sku_active'], 'uq_pv');
            $table->index(['tenant_id', 'product_id'], 'idx_pv_product');

            $this->tenantFk($table, 'product_id', 'products', 'fk_pv_product');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
