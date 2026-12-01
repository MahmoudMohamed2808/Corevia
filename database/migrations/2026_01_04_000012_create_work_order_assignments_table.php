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
        Schema::create('work_order_assignments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('employee_id');
            $table->string('assignment_role', 20)->default('LEAD');
            $table->string('status', 20)->default('ASSIGNED');
            $table->unsignedBigInteger('assigned_by_membership_id')->nullable();
            $table->dateTime('assigned_at', 6);
            $table->dateTime('responded_at', 6)->nullable();
            $table->dateTime('ended_at', 6)->nullable();
            $table->string('notes', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'work_order_id', 'employee_id'], 'uq_woa');
            $table->index(['tenant_id', 'employee_id', 'status'], 'idx_woa_employee');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_woa_wo');
            $this->tenantFk($table, 'employee_id', 'employees', 'fk_woa_employee');
            $this->tenantFk($table, 'assigned_by_membership_id', 'tenant_memberships', 'fk_woa_assigned_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_assignments');
    }
};
