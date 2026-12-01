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
        Schema::create('journal_entry_lines', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedSmallInteger('line_number');
            $table->unsignedBigInteger('account_id');
            $this->money($table, 'debit_amount')->default(0);
            $this->money($table, 'credit_amount')->default(0);
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('cost_center_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('work_order_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'journal_entry_id', 'line_number'], 'uq_jel');
            $table->index(['tenant_id', 'account_id', 'journal_entry_id'], 'idx_jel_account');
            $table->index(['tenant_id', 'branch_id'], 'idx_jel_branch');
            $table->index(['tenant_id', 'cost_center_id'], 'idx_jel_cost_center');
            $table->index(['tenant_id', 'customer_id'], 'idx_jel_customer');
            $table->index(['tenant_id', 'supplier_id'], 'idx_jel_supplier');
            $table->index(['tenant_id', 'work_order_id'], 'idx_jel_wo');

            $this->tenantFk($table, 'journal_entry_id', 'journal_entries', 'fk_jel_entry');
            $this->tenantFk($table, 'account_id', 'accounts', 'fk_jel_account');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_jel_branch');
            $this->tenantFk($table, 'cost_center_id', 'cost_centers', 'fk_jel_cost_center');
            $this->tenantFk($table, 'customer_id', 'customers', 'fk_jel_customer');
            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_jel_supplier');
            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_jel_wo');
        });

        $this->addCheck(
            'journal_entry_lines',
            'chk_jel_side',
            '(debit_amount > 0 and credit_amount = 0) or (debit_amount = 0 and credit_amount > 0)',
        );
        $this->addCheck('journal_entry_lines', 'chk_jel_nonneg', 'debit_amount >= 0 and credit_amount >= 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entry_lines');
    }
};
