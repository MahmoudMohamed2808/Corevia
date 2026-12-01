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
        Schema::create('supplier_returns', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('return_number', 50);
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('goods_receipt_id')->nullable();
            $table->unsignedBigInteger('warehouse_id');
            $table->string('status', 20)->default('DRAFT');
            $table->string('reason', 255)->nullable();
            $this->money($table, 'total')->default(0);
            $table->dateTime('returned_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_sret_public_id');
            $table->unique(['tenant_id', 'return_number'], 'uq_sret_number');
            $table->index(['tenant_id', 'supplier_id', 'status'], 'idx_sret_supplier');

            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_sret_supplier');
            $this->tenantFk($table, 'goods_receipt_id', 'goods_receipts', 'fk_sret_receipt');
            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_sret_warehouse');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_sret_created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_returns');
    }
};
