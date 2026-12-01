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
        Schema::create('visits', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedSmallInteger('visit_number')->default(1);
            $this->state($table)->default('SCHEDULED');
            $table->dateTime('scheduled_start_at', 6)->nullable();
            $table->dateTime('scheduled_end_at', 6)->nullable();
            $table->dateTime('checked_in_at', 6)->nullable();
            $table->dateTime('checked_out_at', 6)->nullable();
            $this->coordinates($table, 'check_in_latitude');
            $this->coordinates($table, 'check_in_longitude');
            $table->decimal('check_in_accuracy_meters', 8, 2)->nullable();
            $this->coordinates($table, 'check_out_latitude');
            $this->coordinates($table, 'check_out_longitude');
            $table->decimal('check_out_accuracy_meters', 8, 2)->nullable();
            $table->string('source', 20)->default('ONLINE');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_visits_public_id');
            $table->unique(['tenant_id', 'work_order_id', 'visit_number'], 'uq_visits_number');
            $table->index(['tenant_id', 'employee_id', 'status', 'scheduled_start_at'], 'idx_visits_employee');
            $table->index(['tenant_id', 'branch_id', 'scheduled_start_at'], 'idx_visits_branch');
            $table->index(['tenant_id', 'work_order_id'], 'idx_visits_wo');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_visits_wo');
            $this->tenantFk($table, 'employee_id', 'employees', 'fk_visits_employee');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_visits_branch');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_visits_created_by');
        });

        $this->addCheck(
            'visits',
            'chk_visits_checkout',
            'checked_out_at is null or checked_in_at is null or checked_out_at > checked_in_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('visits');
    }
};
