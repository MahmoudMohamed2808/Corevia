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
        Schema::create('stock_balances', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('location_scope_id')->storedAs('ifnull(location_id, 0)');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('variant_scope_id')->storedAs('ifnull(variant_id, 0)');
            $this->quantity($table, 'quantity')->default(0);
            $this->quantity($table, 'reserved_quantity')->default(0);
            $table->dateTime('last_movement_at', 6)->nullable();
            $this->timestamps6($table);

            $table->unique(
                ['tenant_id', 'warehouse_id', 'location_scope_id', 'product_id', 'variant_scope_id'],
                'uq_sb_stock',
            );
            $table->index(['tenant_id', 'product_id'], 'idx_sbstock_product');
            $table->index(['tenant_id', 'variant_id'], 'idx_sbstock_variant');
            $table->index(['tenant_id', 'warehouse_id'], 'idx_sbstock_warehouse');

            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_sbstock_warehouse');
            $this->tenantFk($table, 'location_id', 'warehouse_locations', 'fk_sbstock_location');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sbstock_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sbstock_variant');
        });

        $this->addCheck(
            'stock_balances',
            'chk_sbstock_qty',
            'reserved_quantity >= 0 and reserved_quantity <= quantity',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_balances');
    }
};
