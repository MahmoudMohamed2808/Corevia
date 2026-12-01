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
        Schema::create('employee_work_schedules', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('work_schedule_template_id');
            $table->unsignedBigInteger('branch_id');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->unsignedBigInteger('assigned_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'employee_id', 'effective_from', 'effective_until'], 'idx_ews_employee');
            $table->index(['tenant_id', 'branch_id'], 'idx_ews_branch');

            // fk_ews_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'work_schedule_template_id', 'work_schedule_templates', 'fk_ews_template');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_ews_branch');
            $this->tenantFk($table, 'assigned_by_membership_id', 'tenant_memberships', 'fk_ews_assigned_by');
        });

        $this->addCheck(
            'employee_work_schedules',
            'chk_ews_dates',
            'effective_until is null or effective_until >= effective_from',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_work_schedules');
    }
};
