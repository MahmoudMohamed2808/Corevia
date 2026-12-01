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
        Schema::create('work_logs', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('visit_id')->nullable();
            $table->unsignedBigInteger('employee_id');
            $table->string('category', 20)->default('LABOR');
            $table->dateTime('started_at', 6);
            $table->dateTime('ended_at', 6)->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_billable')->default(true);
            $table->string('source', 20)->default('ONLINE');
            $table->unsignedBigInteger('sync_operation_id')->nullable();
            $table->dateTime('client_occurred_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'work_order_id'], 'idx_wl_wo');
            $table->index(['tenant_id', 'employee_id', 'started_at'], 'idx_wl_employee');
            $table->index(['tenant_id', 'visit_id'], 'idx_wl_visit');
            $table->index(['tenant_id', 'sync_operation_id'], 'idx_wl_sync');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_wl_wo');
            $this->tenantFk($table, 'visit_id', 'visits', 'fk_wl_visit');
            $this->tenantFk($table, 'employee_id', 'employees', 'fk_wl_employee');
            $this->tenantFk($table, 'sync_operation_id', 'sync_operations', 'fk_wl_sync');
        });

        $this->addCheck('work_logs', 'chk_wl_duration', 'ended_at is null or ended_at > started_at');
    }

    public function down(): void
    {
        Schema::dropIfExists('work_logs');
    }
};
