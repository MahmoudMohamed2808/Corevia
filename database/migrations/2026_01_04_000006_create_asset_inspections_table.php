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
        Schema::create('asset_inspections', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('asset_id');
            $table->unsignedBigInteger('work_order_id')->nullable();
            $table->unsignedBigInteger('visit_id')->nullable();
            $this->state($table, 'inspection_type')->default('PERIODIC');
            $table->dateTime('inspected_at', 6);
            $table->unsignedBigInteger('inspected_by_employee_id')->nullable();
            $table->string('result', 20);
            $table->text('findings')->nullable();
            $table->date('next_due_at')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_ai_public_id');
            $table->index(['tenant_id', 'asset_id', 'inspected_at'], 'idx_ai_asset');
            $table->index(['tenant_id', 'next_due_at'], 'idx_ai_due');
            $table->index(['tenant_id', 'work_order_id'], 'idx_ai_wo');

            $this->tenantFk($table, 'asset_id', 'assets', 'fk_ai_asset');
            // fk_ai_wo / fk_ai_visit are omitted: work_orders and visits are created
            // later in this batch, so their composite targets do not exist yet.
            $this->tenantFk($table, 'inspected_by_employee_id', 'employees', 'fk_ai_employee');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_inspections');
    }
};
