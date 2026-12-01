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
        Schema::create('customer_invoices', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('document_type', 20)->default('INVOICE');
            $table->string('document_number', 50);
            $table->unsignedBigInteger('parent_invoice_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('customer_site_id')->nullable();
            $table->unsignedBigInteger('work_order_id')->nullable();
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('customer_agreement_id')->nullable();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $this->money($table, 'subtotal')->default(0);
            $this->money($table, 'discount_total')->default(0);
            $this->money($table, 'tax_total')->default(0);
            $this->money($table, 'total')->default(0);
            $this->money($table, 'base_total')->default(0);
            $this->money($table, 'paid_amount')->default(0);
            $this->money($table, 'balance')->default(0);
            $table->string('status', 20)->default('DRAFT');
            $table->date('issue_date');
            $table->date('due_date')->nullable();
            $table->dateTime('posted_at', 6)->nullable();
            $table->dateTime('voided_at', 6)->nullable();
            $table->string('void_reason', 255)->nullable();
            $this->state($table, 'eta_status')->default('NOT_SUBMITTED');
            $table->char('eta_uuid', 36)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->string('eta_reference', 100)->nullable();
            $table->dateTime('eta_submitted_at', 6)->nullable();
            $table->dateTime('eta_accepted_at', 6)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_ci_public_id');
            $table->unique(['tenant_id', 'document_type', 'document_number'], 'uq_ci_number');
            $table->unique(['tenant_id', 'eta_uuid'], 'uq_ci_eta_uuid');
            $table->index(['tenant_id', 'customer_id', 'status'], 'idx_ci_customer');
            $table->index(['tenant_id', 'due_date', 'status'], 'idx_ci_due');
            $table->index(['tenant_id', 'work_order_id'], 'idx_ci_wo');
            $table->index(['tenant_id', 'booking_id'], 'idx_ci_booking');
            $table->index(['tenant_id', 'parent_invoice_id'], 'idx_ci_parent');
            $table->index(['tenant_id', 'eta_status'], 'idx_ci_eta');
            $table->index(['tenant_id', 'branch_id', 'issue_date'], 'idx_ci_branch_date');

            $this->tenantFk($table, 'parent_invoice_id', 'customer_invoices', 'fk_ci_parent');
            $this->tenantFk($table, 'customer_id', 'customers', 'fk_ci_customer');
            $this->tenantFk($table, 'customer_site_id', 'customer_sites', 'fk_ci_site');
            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_ci_wo');
            $this->tenantFk($table, 'booking_id', 'bookings', 'fk_ci_booking');
            $this->tenantFk($table, 'customer_agreement_id', 'customer_agreements', 'fk_ci_agreement');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_ci_branch');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_ci_currency');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_ci_created_by');
        });

        $this->addCheck(
            'customer_invoices',
            'chk_ci_amounts',
            'subtotal >= 0 and discount_total >= 0 and tax_total >= 0 and total >= 0 and paid_amount >= 0 and balance >= 0',
        );
        $this->addCheck(
            'customer_invoices',
            'chk_ci_credit_note',
            "document_type <> 'CREDIT_NOTE' or parent_invoice_id is not null",
        );
        $this->addCheck(
            'customer_invoices',
            'chk_ci_immutable',
            "status <> 'VOID' or voided_at is not null",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_invoices');
    }
};
