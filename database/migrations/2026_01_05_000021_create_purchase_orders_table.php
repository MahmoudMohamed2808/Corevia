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
        Schema::create('purchase_orders', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('order_number', 50);
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('warehouse_id');
            $table->unsignedBigInteger('purchase_request_id')->nullable();
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $this->state($table)->default('DRAFT');
            $table->date('order_date');
            $table->date('expected_date')->nullable();
            $this->money($table, 'subtotal')->default(0);
            $this->money($table, 'discount_total')->default(0);
            $this->money($table, 'tax_total')->default(0);
            $this->money($table, 'total')->default(0);
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('approved_by_membership_id')->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_po_public_id');
            $table->unique(['tenant_id', 'order_number'], 'uq_po_number');
            $table->index(['tenant_id', 'supplier_id', 'status'], 'idx_po_supplier');
            $table->index(['tenant_id', 'status', 'order_date'], 'idx_po_status');
            $table->index(['tenant_id', 'branch_id'], 'idx_po_branch');

            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_po_supplier');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_po_branch');
            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_po_warehouse');
            $this->tenantFk($table, 'purchase_request_id', 'purchase_requests', 'fk_po_request');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_po_currency');
            $this->tenantFk($table, 'approved_by_membership_id', 'tenant_memberships', 'fk_po_approved_by');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_po_created_by');
        });

        $this->addCheck(
            'purchase_orders',
            'chk_po_totals',
            'subtotal >= 0 and total = subtotal - discount_total + tax_total',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_orders');
    }
};
