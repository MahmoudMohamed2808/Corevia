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
        Schema::create('bookings', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('booking_number', 50);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('customer_site_id')->nullable();
            $table->unsignedBigInteger('customer_contact_id')->nullable();
            $table->unsignedBigInteger('asset_id')->nullable();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('service_package_id')->nullable();
            $table->unsignedBigInteger('booking_slot_id')->nullable();
            $table->string('booking_mode', 20);
            $this->state($table)->default('REQUESTED');
            $table->string('source', 20)->default('STAFF');
            $table->string('priority', 20)->default('NORMAL');
            $table->dateTime('requested_start_at', 6);
            $table->dateTime('requested_end_at', 6)->nullable();
            $table->dateTime('confirmed_start_at', 6)->nullable();
            $table->dateTime('confirmed_end_at', 6)->nullable();
            $table->text('customer_note')->nullable();
            $table->text('internal_note')->nullable();
            $table->string('cancellation_reason', 255)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->unsignedBigInteger('customer_user_id')->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->unsignedBigInteger('approved_by_membership_id')->nullable();
            $table->dateTime('converted_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_bookings_public_id');
            $table->unique(['tenant_id', 'booking_number'], 'uq_bookings_number');
            $table->index(['tenant_id', 'customer_id', 'status'], 'idx_bookings_customer');
            $table->index(['tenant_id', 'branch_id', 'requested_start_at'], 'idx_bookings_branch_date');
            $table->index(['tenant_id', 'status', 'requested_start_at'], 'idx_bookings_status');
            $table->index(['tenant_id', 'booking_slot_id'], 'idx_bookings_slot');
            $table->index(['tenant_id', 'created_by_membership_id'], 'idx_bookings_created_by');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_bookings_customer');
            $this->tenantFk($table, 'customer_site_id', 'customer_sites', 'fk_bookings_site');
            $this->tenantFk($table, 'customer_contact_id', 'customer_contacts', 'fk_bookings_contact');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_bookings_branch');
            $this->tenantFk($table, 'service_id', 'services', 'fk_bookings_service');
            $this->tenantFk($table, 'service_package_id', 'service_packages', 'fk_bookings_package');
            $this->tenantFk($table, 'booking_slot_id', 'booking_slots', 'fk_bookings_slot');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_bookings_created_by');
            $this->tenantFk($table, 'customer_user_id', 'customer_users', 'fk_bookings_customer_user');
            $this->tenantFk($table, 'approved_by_membership_id', 'tenant_memberships', 'fk_bookings_approved_by');

            // asset_id -> assets has no FK here: the table is created in a later batch (see report).
        });

        $this->addCheck('bookings', 'chk_bookings_mode', "booking_mode in ('APPROVAL', 'DIRECT')");
        $this->addCheck('bookings', 'chk_bookings_window', 'requested_end_at is null or requested_end_at > requested_start_at');
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
