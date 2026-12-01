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
        Schema::create('stock_reservations', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $this->quantity($table, 'quantity');
            $table->string('status', 20)->default('RESERVED');
            $table->dateTime('expires_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $this->timestamps6($table);

            $table->index(['tenant_id', 'work_order_id', 'status'], 'idx_sr_wo');
            $table->index(['tenant_id', 'warehouse_id', 'product_id'], 'idx_sr_product');
            $table->index(['tenant_id', 'expires_at', 'status'], 'idx_sr_expiry');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_sr_wo');
            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_sr_warehouse');
            $this->tenantFk($table, 'product_id', 'products', 'fk_sr_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_sr_variant');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_sr_created_by');
        });

        $this->addCheck('stock_reservations', 'chk_sr_qty', 'quantity > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_reservations');
    }
};
