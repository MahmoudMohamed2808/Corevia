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
        Schema::create('supplier_payments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('payment_number', 50);
            $table->unsignedBigInteger('supplier_id');
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $this->money($table, 'amount');
            $this->money($table, 'unallocated_amount')->default(0);
            $table->string('method', 20)->default('CASH');
            $table->string('reference', 100)->nullable();
            $table->dateTime('paid_at', 6);
            $table->string('status', 20)->default('POSTED');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_spay_public_id');
            $table->unique(['tenant_id', 'payment_number'], 'uq_spay_number');
            $table->index(['tenant_id', 'supplier_id', 'paid_at'], 'idx_spay_supplier');

            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_spay_supplier');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_spay_currency');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_spay_created_by');
        });

        $this->addCheck(
            'supplier_payments',
            'chk_spay_amount',
            'amount > 0 and unallocated_amount >= 0',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
    }
};
