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
        Schema::create('employee_branch_assignments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('branch_id');
            $table->boolean('is_primary')->default(false);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->string('assignment_note', 255)->nullable();
            $table->unsignedBigInteger('assigned_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'employee_id', 'branch_id', 'effective_from'], 'uq_eba');
            $table->index(['tenant_id', 'employee_id'], 'idx_eba_employee');
            $table->index(['tenant_id', 'branch_id'], 'idx_eba_branch');
            $table->index(['tenant_id', 'employee_id', 'is_primary'], 'idx_eba_primary');

            // fk_eba_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_eba_branch');
            $this->tenantFk($table, 'assigned_by_membership_id', 'tenant_memberships', 'fk_eba_assigned_by');
        });

        $this->addCheck(
            'employee_branch_assignments',
            'chk_eba_dates',
            'effective_until is null or effective_until >= effective_from',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_branch_assignments');
    }
};
