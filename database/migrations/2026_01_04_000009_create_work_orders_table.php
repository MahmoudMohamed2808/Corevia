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
        Schema::create('work_orders', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('work_order_number', 50);
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('customer_site_id')->nullable();
            $table->unsignedBigInteger('asset_id')->nullable();
            $table->unsignedBigInteger('customer_agreement_id')->nullable();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedBigInteger('service_package_id')->nullable();
            $this->state($table, 'work_type')->default('REPAIR');
            $table->string('priority', 20)->default('NORMAL');
            $this->state($table)->default('DRAFT');
            $table->string('source', 20)->default('MANUAL');
            $table->boolean('is_warranty')->default(false);
            $table->dateTime('sla_due_at', 6)->nullable();
            $table->dateTime('scheduled_start_at', 6)->nullable();
            $table->dateTime('scheduled_end_at', 6)->nullable();
            $table->text('description')->nullable();
            $table->text('internal_note')->nullable();
            $this->money($table, 'estimated_total', true);
            $this->money($table, 'actual_total', true);
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('closed_at', 6)->nullable();
            $table->unsignedBigInteger('closed_by_membership_id')->nullable();
            $table->dateTime('cancelled_at', 6)->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_wo_public_id');
            $table->unique(['tenant_id', 'work_order_number'], 'uq_wo_number');
            $table->index(['tenant_id', 'customer_id', 'status'], 'idx_wo_customer');
            $table->index(['tenant_id', 'branch_id', 'status', 'scheduled_start_at'], 'idx_wo_branch_sched');
            $table->index(['tenant_id', 'status', 'sla_due_at'], 'idx_wo_sla');
            $table->index(['tenant_id', 'booking_id'], 'idx_wo_booking');
            $table->index(['tenant_id', 'asset_id'], 'idx_wo_asset');
            $table->index(['tenant_id', 'customer_agreement_id'], 'idx_wo_agreement');
            $table->index(['tenant_id', 'service_id'], 'idx_wo_service');
            $table->index(['tenant_id', 'customer_site_id'], 'idx_wo_site');
            $table->index(['tenant_id', 'created_by_membership_id'], 'idx_wo_created_by');

            $this->tenantFk($table, 'booking_id', 'bookings', 'fk_wo_booking');
            $this->tenantFk($table, 'customer_id', 'customers', 'fk_wo_customer');
            $this->tenantFk($table, 'customer_site_id', 'customer_sites', 'fk_wo_site');
            $this->tenantFk($table, 'customer_agreement_id', 'customer_agreements', 'fk_wo_agreement');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_wo_branch');
            $this->tenantFk($table, 'service_id', 'services', 'fk_wo_service');
            $this->tenantFk($table, 'service_package_id', 'service_packages', 'fk_wo_package');
            $this->tenantFk($table, 'asset_id', 'assets', 'fk_wo_asset');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_wo_created_by');
            $this->tenantFk($table, 'closed_by_membership_id', 'tenant_memberships', 'fk_wo_closed_by');
        });

        $this->addCheck(
            'work_orders',
            'chk_wo_window',
            'scheduled_end_at is null or scheduled_start_at is null or scheduled_end_at > scheduled_start_at',
        );
        $this->addCheck('work_orders', 'chk_wo_cancel', "status <> 'CANCELLED' or cancelled_at is not null");
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
