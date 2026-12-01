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
        Schema::create('work_order_materials', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('visit_id')->nullable();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variant_id')->nullable();
            $table->unsignedBigInteger('warehouse_id');
            $this->quantity($table, 'quantity');
            $this->money($table, 'unit_cost')->default(0);
            $this->money($table, 'unit_price')->default(0);
            $table->string('source', 20)->default('STOCK');
            $table->unsignedBigInteger('stock_movement_id')->nullable();
            $table->boolean('is_returned')->default(false);
            $this->quantity($table, 'returned_quantity')->default(0);
            $table->unsignedBigInteger('created_by_employee_id')->nullable();
            $this->timestamps6($table);

            $table->index(['tenant_id', 'work_order_id'], 'idx_wom_wo');
            $table->index(['tenant_id', 'product_id'], 'idx_wom_product');
            $table->index(['tenant_id', 'visit_id'], 'idx_wom_visit');
            $table->index(['tenant_id', 'stock_movement_id'], 'idx_wom_movement');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_wom_wo');
            $this->tenantFk($table, 'visit_id', 'visits', 'fk_wom_visit');
            $this->tenantFk($table, 'product_id', 'products', 'fk_wom_product');
            $this->tenantFk($table, 'variant_id', 'product_variants', 'fk_wom_variant');
            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_wom_warehouse');
            $this->tenantFk($table, 'stock_movement_id', 'stock_movements', 'fk_wom_movement');
            $this->tenantFk($table, 'created_by_employee_id', 'employees', 'fk_wom_employee');
        });

        $this->addCheck(
            'work_order_materials',
            'chk_wom_qty',
            'quantity > 0 and returned_quantity >= 0 and returned_quantity <= quantity',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_materials');
    }
};
