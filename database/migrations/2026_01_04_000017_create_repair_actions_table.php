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
        Schema::create('repair_actions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('diagnosis_id')->nullable();
            $table->string('action_type', 20);
            $table->string('description', 255);
            $table->unsignedBigInteger('performed_by_employee_id')->nullable();
            $table->dateTime('performed_at', 6)->nullable();
            $table->string('result', 20)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'work_order_id'], 'idx_ra_wo');
            $table->index(['tenant_id', 'diagnosis_id'], 'idx_ra_diagnosis');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_ra_wo');
            $this->tenantFk($table, 'diagnosis_id', 'diagnoses', 'fk_ra_diagnosis');
            $this->tenantFk($table, 'performed_by_employee_id', 'employees', 'fk_ra_employee');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('repair_actions');
    }
};
