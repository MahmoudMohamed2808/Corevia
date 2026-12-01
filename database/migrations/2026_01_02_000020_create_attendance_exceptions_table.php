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
        Schema::create('attendance_exceptions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('attendance_record_id')->nullable();
            $table->unsignedBigInteger('attendance_event_id')->nullable();
            $table->unsignedBigInteger('shift_assignment_id')->nullable();
            $table->string('exception_code', 60);
            $table->string('severity', 20)->default('WARNING');
            $table->text('description')->nullable();
            $table->json('evidence')->nullable();
            $this->state($table, 'status')->default('OPEN');
            $table->unsignedBigInteger('resolved_by_membership_id')->nullable();
            $table->text('resolution_note')->nullable();
            $table->dateTime('resolved_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_aex_public_id');
            $table->index(['tenant_id', 'employee_id', 'status'], 'idx_aex_employee');
            $table->index(['tenant_id', 'exception_code', 'status'], 'idx_aex_code');
            $table->index(['tenant_id', 'created_at'], 'idx_aex_created');
            $table->index(['tenant_id', 'attendance_record_id'], 'idx_aex_record');
            $table->index(['tenant_id', 'attendance_event_id'], 'idx_aex_event');
            $table->index(['tenant_id', 'shift_assignment_id'], 'idx_aex_shift');

            // fk_aex_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'attendance_record_id', 'attendance_records', 'fk_aex_record');
            $this->tenantFk($table, 'attendance_event_id', 'attendance_events', 'fk_aex_event');
            $this->tenantFk($table, 'shift_assignment_id', 'shift_assignments', 'fk_aex_shift');
            $this->tenantFk($table, 'resolved_by_membership_id', 'tenant_memberships', 'fk_aex_resolved_by');
        });

        $this->addCheck(
            'attendance_exceptions',
            'chk_aex_severity',
            "severity in ('INFO','WARNING','CRITICAL')",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_exceptions');
    }
};
