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
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('location_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->state($table, 'movement_type');
            $this->quantity($table, 'quantity');
            $this->money($table, 'unit_cost')->default(0);
            $this->money($table, 'total_cost')->default(0);
            $table->string('reference_type', 50)->nullable();
            $this->ulidColumn($table, 'reference_public_id')->nullable();
            $table->unsignedBigInteger('work_order_id')->nullable();
            $table->unsignedBigInteger('stock_transfer_id')->nullable();
            $table->unsignedBigInteger('stock_adjustment_id')->nullable();
            $table->dateTime('occurred_at', 6);
            $table->string('notes', 255)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'public_id'], 'uq_sm_public_id');
            $table->index(['tenant_id', 'product_id', 'occurred_at'], 'idx_sm_product');
            $table->index(['tenant_id', 'warehouse_id', 'occurred_at'], 'idx_sm_warehouse');
            $table->index(['tenant_id', 'reference_type', 'reference_public_id'], 'idx_sm_reference');
            $table->index(['tenant_id', 'work_order_id'], 'idx_sm_wo');
            $table->index(['tenant_id', 'movement_type', 'occurred_at'], 'idx_sm_type');

            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_sm_warehouse');
            $this->tenantFk($table, 'location_id', 'warehouse_locations', 'fk_sm_location');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sm_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sm_variant');
            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_sm_wo');
        });

        $this->addCheck('stock_movements', 'chk_sm_qty', 'quantity <> 0');
        $this->addCheck('stock_movements', 'chk_sm_cost', 'unit_cost >= 0 and total_cost >= 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
