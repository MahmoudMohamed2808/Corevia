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
        Schema::create('diagnoses', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('visit_id')->nullable();
            $table->unsignedBigInteger('asset_id')->nullable();
            $table->text('symptom');
            $table->text('root_cause')->nullable();
            $table->string('severity', 20)->default('MINOR');
            $table->boolean('is_confirmed')->default(false);
            $table->unsignedBigInteger('diagnosed_by_employee_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'work_order_id'], 'idx_dg_wo');
            $table->index(['tenant_id', 'visit_id'], 'idx_dg_visit');
            $table->index(['tenant_id', 'asset_id'], 'idx_dg_asset');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_dg_wo');
            $this->tenantFk($table, 'visit_id', 'visits', 'fk_dg_visit');
            $this->tenantFk($table, 'diagnosed_by_employee_id', 'employees', 'fk_dg_employee');
            // asset_id FK is deferred to Part 8 (fk_dg_asset).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diagnoses');
    }
};
