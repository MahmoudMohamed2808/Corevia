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
        Schema::create('booking_assignments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('status', 20)->default('ASSIGNED');
            $table->unsignedBigInteger('assigned_by_membership_id')->nullable();
            $table->dateTime('assigned_at', 6);
            $table->dateTime('responded_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'booking_id', 'employee_id'], 'uq_ba_assign');
            $table->index(['tenant_id', 'employee_id', 'status'], 'idx_ba_employee');

            $this->tenantFk($table, 'booking_id', 'bookings', 'fk_ba_assign_booking');
            $this->tenantFk($table, 'assigned_by_membership_id', 'tenant_memberships', 'fk_ba_assign_by');

            // employee_id -> employees has no FK here: that table is created in a later batch (see report).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_assignments');
    }
};
