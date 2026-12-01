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
        Schema::create('supplier_payment_allocations', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('supplier_payment_id');
            $table->unsignedBigInteger('supplier_invoice_id');
            $this->money($table, 'amount');
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'supplier_payment_id', 'supplier_invoice_id'], 'uq_spa');
            $table->index(['tenant_id', 'supplier_invoice_id'], 'idx_spa_invoice');

            $this->tenantFk($table, 'supplier_payment_id', 'supplier_payments', 'fk_spa_payment');
            $this->tenantFk($table, 'supplier_invoice_id', 'supplier_invoices', 'fk_spa_invoice');
        });

        $this->addCheck('supplier_payment_allocations', 'chk_spa_amount', 'amount > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payment_allocations');
    }
};
