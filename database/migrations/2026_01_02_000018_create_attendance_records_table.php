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
        Schema::create('attendance_records', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('shift_assignment_id');
            $table->date('attendance_date');
            $this->state($table, 'attendance_status')->default('PENDING');
            $table->dateTime('first_check_in_at', 6)->nullable();
            $table->dateTime('last_check_out_at', 6)->nullable();
            $table->unsignedInteger('worked_minutes')->default(0);
            $table->unsignedInteger('break_minutes')->default(0);
            $table->unsignedInteger('late_minutes')->default(0);
            $table->unsignedInteger('early_leave_minutes')->default(0);
            $table->unsignedInteger('overtime_minutes')->default(0);
            $this->state($table, 'validation_status')->default('PENDING');
            $table->unsignedBigInteger('applied_attendance_policy_id')->nullable();
            $table->json('policy_snapshot')->nullable();
            $table->dateTime('calculated_at', 6)->nullable();
            $table->unsignedBigInteger('reviewed_by_membership_id')->nullable();
            $table->dateTime('reviewed_at', 6)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_ar_public_id');
            $table->unique(['tenant_id', 'shift_assignment_id'], 'uq_ar_shift');
            $table->index(['tenant_id', 'employee_id', 'attendance_date'], 'idx_ar_employee_date');
            $table->index(['tenant_id', 'attendance_date', 'attendance_status'], 'idx_ar_date_status');
            $table->index(['tenant_id', 'validation_status'], 'idx_ar_validation');
            $table->index(['tenant_id', 'applied_attendance_policy_id'], 'idx_ar_policy');
            $table->index(['tenant_id', 'reviewed_by_membership_id'], 'idx_ar_reviewer');

            // fk_ar_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'shift_assignment_id', 'shift_assignments', 'fk_ar_shift');
            $this->tenantFk($table, 'applied_attendance_policy_id', 'attendance_policies', 'fk_ar_policy');
            $this->tenantFk($table, 'reviewed_by_membership_id', 'tenant_memberships', 'fk_ar_reviewer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_records');
    }
};
