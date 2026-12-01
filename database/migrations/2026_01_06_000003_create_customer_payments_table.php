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
        Schema::create('customer_payments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('payment_number', 50);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $this->money($table, 'amount');
            $this->money($table, 'base_amount')->default(0);
            $this->money($table, 'unallocated_amount')->default(0);
            $table->string('method', 20)->default('CASH');
            $table->string('reference', 100)->nullable();
            $table->dateTime('received_at', 6);
            $table->string('status', 20)->default('POSTED');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_cp_public_id');
            $table->unique(['tenant_id', 'payment_number'], 'uq_cp_number');
            $table->index(['tenant_id', 'customer_id', 'received_at'], 'idx_cp_customer');
            $table->index(['tenant_id', 'branch_id', 'received_at'], 'idx_cp_branch');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cp_customer');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_cp_branch');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_cp_currency');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_cp_created_by');
        });

        $this->addCheck(
            'customer_payments',
            'chk_cp_amount',
            'amount > 0 and unallocated_amount >= 0 and unallocated_amount <= amount',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_payments');
    }
};
