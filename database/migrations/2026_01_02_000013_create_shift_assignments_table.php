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
        Schema::create('shift_assignments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('shift_template_id')->nullable();
            $table->unsignedBigInteger('employee_work_schedule_id')->nullable();
            $table->date('shift_date');
            $this->asciiColumn($table, 'timezone', 64)->default('Africa/Cairo');
            $table->dateTime('local_start_at');
            $table->dateTime('local_end_at');
            $table->dateTime('scheduled_start_at', 6);
            $table->dateTime('scheduled_end_at', 6);
            $table->unsignedSmallInteger('planned_break_minutes')->default(0);
            $this->state($table, 'status')->default('SCHEDULED');
            $table->unsignedBigInteger('assigned_by_membership_id')->nullable();
            $table->dateTime('assigned_at', 6)->nullable();
            $table->string('notes', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_sa_public_id');
            $table->index(['tenant_id', 'employee_id', 'shift_date'], 'idx_sa_employee');
            $table->index(['tenant_id', 'branch_id', 'shift_date'], 'idx_sa_branch');
            $table->index(['tenant_id', 'status'], 'idx_sa_status');
            $table->index(['tenant_id', 'scheduled_start_at'], 'idx_sa_start');

            // fk_sa_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_sa_branch');
            $this->tenantFk($table, 'shift_template_id', 'shift_templates', 'fk_sa_template');
            $this->tenantFk($table, 'employee_work_schedule_id', 'employee_work_schedules', 'fk_sa_ews');
            $this->tenantFk($table, 'assigned_by_membership_id', 'tenant_memberships', 'fk_sa_assigned_by');
        });

        $this->addCheck(
            'shift_assignments',
            'chk_sa_window',
            'scheduled_end_at > scheduled_start_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_assignments');
    }
};
