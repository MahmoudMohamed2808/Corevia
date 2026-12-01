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
        Schema::create('employee_leaves', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('employee_id');
            $this->state($table, 'leave_type');
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6);
            $this->state($table, 'status')->default('PENDING');
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('approved_by_membership_id')->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_el_public_id');
            $table->index(['tenant_id', 'employee_id', 'starts_at'], 'idx_el_employee');
            $table->index(['tenant_id', 'status'], 'idx_el_status');

            // fk_el_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'approved_by_membership_id', 'tenant_memberships', 'fk_el_approved_by');
        });

        $this->addCheck(
            'employee_leaves',
            'chk_el_dates',
            'ends_at >= starts_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_leaves');
    }
};
