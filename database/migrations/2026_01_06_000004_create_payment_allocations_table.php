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
        Schema::create('payment_allocations', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_payment_id');
            $table->unsignedBigInteger('customer_invoice_id');
            $this->money($table, 'amount');
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'customer_payment_id', 'customer_invoice_id'], 'uq_pay_alloc');
            $table->index(['tenant_id', 'customer_invoice_id'], 'idx_pay_alloc_invoice');

            $this->tenantFk($table, 'customer_payment_id', 'customer_payments', 'fk_pay_alloc_payment');
            $this->tenantFk($table, 'customer_invoice_id', 'customer_invoices', 'fk_pay_alloc_invoice');
        });

        $this->addCheck('payment_allocations', 'chk_pay_alloc_amount', 'amount > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_allocations');
    }
};
