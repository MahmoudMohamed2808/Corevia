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
        Schema::create('supplier_invoices', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('purchase_order_id')->nullable();
            $table->unsignedBigInteger('goods_receipt_id')->nullable();
            $table->string('supplier_invoice_number', 100);
            $table->string('internal_number', 50)->nullable();
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $this->money($table, 'subtotal')->default(0);
            $this->money($table, 'tax_total')->default(0);
            $this->money($table, 'total')->default(0);
            $this->money($table, 'paid_amount')->default(0);
            $this->money($table, 'balance')->default(0);
            $table->string('status', 20)->default('DRAFT');
            $table->string('match_status', 20)->default('PENDING');
            $this->money($table, 'variance_amount', true);
            $table->text('notes')->nullable();
            $table->dateTime('posted_at', 6)->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_si_public_id');
            $table->unique(['tenant_id', 'supplier_id', 'supplier_invoice_number'], 'uq_si_supplier_number');
            $table->index(['tenant_id', 'supplier_id', 'status'], 'idx_si_supplier');
            $table->index(['tenant_id', 'due_date', 'status'], 'idx_si_due');
            $table->index(['tenant_id', 'purchase_order_id'], 'idx_si_po');

            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_si_supplier');
            $this->tenantFk($table, 'purchase_order_id', 'purchase_orders', 'fk_si_po');
            $this->tenantFk($table, 'goods_receipt_id', 'goods_receipts', 'fk_si_receipt');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_si_currency');
        });

        $this->addCheck(
            'supplier_invoices',
            'chk_si_totals',
            'total >= 0 and paid_amount >= 0 and balance >= 0',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_invoices');
    }
};
