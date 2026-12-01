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
        Schema::create('stock_count_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('stock_count_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('location_id')->nullable();
            $this->quantity($table, 'expected_quantity')->default(0);
            $this->quantity($table, 'counted_quantity', true);
            $this->quantity($table, 'variance_quantity', true);
            $this->money($table, 'unit_cost')->default(0);
            $table->string('notes', 255)->nullable();
            $this->timestamps6($table);

            $table->index(['tenant_id', 'stock_count_id'], 'idx_sci_count');
            $table->index(['tenant_id', 'product_id'], 'idx_sci_product');

            $this->tenantFk($table, 'stock_count_id', 'stock_counts', 'fk_sci_count');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sci_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sci_variant');
            $this->tenantFk($table, 'location_id', 'warehouse_locations', 'fk_sci_location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_count_items');
    }
};
