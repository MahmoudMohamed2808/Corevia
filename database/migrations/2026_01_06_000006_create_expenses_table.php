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
        Schema::create('expenses', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('expense_number', 50);
            $table->unsignedBigInteger('expense_category_id')->nullable();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('supplier_id')->nullable();
            $table->unsignedBigInteger('work_order_id')->nullable();
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $this->money($table, 'amount');
            $this->money($table, 'tax_amount')->default(0);
            $this->money($table, 'total')->default(0);
            $table->dateTime('paid_at', 6)->nullable();
            $table->string('payment_method', 20)->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->string('description', 255)->nullable();
            $table->unsignedBigInteger('receipt_attachment_id')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->unsignedBigInteger('approved_by_membership_id')->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_exp_public_id');
            $table->unique(['tenant_id', 'expense_number'], 'uq_exp_number');
            $table->index(['tenant_id', 'created_at'], 'idx_exp_date');
            $table->index(['tenant_id', 'branch_id'], 'idx_exp_branch');
            $table->index(['tenant_id', 'expense_category_id'], 'idx_exp_category');
            $table->index(['tenant_id', 'work_order_id'], 'idx_exp_wo');

            $this->tenantFk($table, 'expense_category_id', 'expense_categories', 'fk_exp_category');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_exp_branch');
            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_exp_supplier');
            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_exp_wo');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_exp_currency');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_exp_created_by');
            $this->tenantFk($table, 'approved_by_membership_id', 'tenant_memberships', 'fk_exp_approved_by');
            // fk_exp_receipt (receipt_attachment_id -> attachments) is a deferred FK added in the files/reports batch.
        });

        $this->addCheck('expenses', 'chk_exp_amounts', 'amount >= 0 and tax_amount >= 0 and total = amount + tax_amount');
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};
