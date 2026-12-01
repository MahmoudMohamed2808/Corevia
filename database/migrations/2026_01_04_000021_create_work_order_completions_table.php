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
        Schema::create('work_order_completions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $table->unsignedBigInteger('completed_by_employee_id');
            $table->dateTime('completed_at', 6);
            $table->text('work_summary')->nullable();
            $table->boolean('first_time_fix')->nullable();
            $table->unsignedTinyInteger('customer_rating')->nullable();
            $table->string('customer_rating_note', 255)->nullable();
            $table->boolean('follow_up_required')->default(false);
            $table->string('follow_up_reason', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'work_order_id'], 'uq_woc_wo');
            $table->index(['tenant_id', 'completed_by_employee_id'], 'idx_woc_completed_by');
            $table->index(['tenant_id', 'customer_rating'], 'idx_woc_rating');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_woc_wo');
            $this->tenantFk($table, 'completed_by_employee_id', 'employees', 'fk_woc_employee');
        });

        $this->addCheck('work_order_completions', 'chk_woc_rating', 'customer_rating is null or customer_rating between 1 and 5');
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_completions');
    }
};
