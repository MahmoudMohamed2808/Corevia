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
        Schema::create('attendance_policy_assignments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('attendance_policy_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'branch_id', 'effective_from'], 'idx_apa_branch');
            $table->index(['tenant_id', 'employee_id', 'effective_from'], 'idx_apa_employee');
            $table->index(['tenant_id', 'attendance_policy_id'], 'idx_apa_policy');

            $this->tenantFk($table, 'attendance_policy_id', 'attendance_policies', 'fk_apa_policy');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_apa_branch');
            // fk_apa_employee -> employees is added in the batch that creates employees.
        });

        $this->addCheck(
            'attendance_policy_assignments',
            'chk_apa_target',
            'branch_id is null or employee_id is null',
        );
        $this->addCheck(
            'attendance_policy_assignments',
            'chk_apa_dates',
            'effective_until is null or effective_until >= effective_from',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_policy_assignments');
    }
};
