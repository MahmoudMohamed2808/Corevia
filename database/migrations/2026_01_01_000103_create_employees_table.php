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
        Schema::create('employees', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('tenant_membership_id')->nullable();
            $table->string('employee_code', 40);
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('display_name', 150)->nullable();
            $table->string('job_title', 120)->nullable();
            $table->string('employment_type', 30);
            $table->date('hire_date')->nullable();
            $table->date('termination_date')->nullable();
            $table->unsignedBigInteger('manager_employee_id')->nullable();
            $table->string('status', 30)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $table->string('employee_code_active', 40)
                ->storedAs('if(deleted_at is null, employee_code, null)');

            $table->unique(['tenant_id', 'public_id'], 'uq_employees_public_id');
            $table->unique(['tenant_id', 'employee_code_active'], 'uq_employees_code');
            $table->unique(['tenant_id', 'tenant_membership_id'], 'uq_employees_membership');
            $table->index(['tenant_id', 'status'], 'idx_employees_status');
            $table->index(['tenant_id', 'first_name', 'last_name'], 'idx_employees_name');
            $table->index(['tenant_id', 'manager_employee_id'], 'idx_employees_manager');
            $this->tenantFk($table, 'tenant_membership_id', 'tenant_memberships', 'fk_employees_membership');
            $this->tenantFk($table, 'manager_employee_id', 'employees', 'fk_employees_manager');
        });

        $this->addCheck(
            'employees',
            'chk_employees_dates',
            'termination_date is null or hire_date is null or termination_date >= hire_date',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
