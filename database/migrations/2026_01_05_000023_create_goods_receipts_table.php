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
        Schema::create('goods_receipts', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('receipt_number', 50);
            $table->unsignedBigInteger('purchase_order_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->string('supplier_delivery_note', 100)->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->dateTime('received_at', 6)->nullable();
            $table->unsignedBigInteger('received_by_membership_id')->nullable();
            $table->text('notes')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_gr_public_id');
            $table->unique(['tenant_id', 'receipt_number'], 'uq_gr_number');
            $table->index(['tenant_id', 'purchase_order_id'], 'idx_gr_po');
            $table->index(['tenant_id', 'status', 'received_at'], 'idx_gr_status');

            $this->tenantFk($table, 'purchase_order_id', 'purchase_orders', 'fk_gr_po');
            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_gr_warehouse');
            $this->tenantFk($table, 'received_by_membership_id', 'tenant_memberships', 'fk_gr_received_by');
        });

        $this->addCheck(
            'goods_receipts',
            'chk_gr_posted',
            "status <> 'POSTED' or received_at is not null",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('goods_receipts');
    }
};
