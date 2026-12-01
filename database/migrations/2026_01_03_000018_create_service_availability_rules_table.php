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
        Schema::create('service_availability_rules', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedTinyInteger('day_of_week');
            $table->time('open_time');
            $table->time('close_time');
            $table->unsignedSmallInteger('slot_duration_minutes')->default(60);
            $table->unsignedSmallInteger('capacity_per_slot')->default(1);
            $table->unsignedSmallInteger('lead_time_hours')->default(0);
            $table->unsignedSmallInteger('max_advance_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'branch_id', 'service_id', 'day_of_week'], 'idx_sar_lookup');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_sar_branch');
            $this->tenantFk($table, 'service_id', 'services', 'fk_sar_service');
        });

        $this->addCheck('service_availability_rules', 'chk_sar_time', 'close_time > open_time');
        $this->addCheck('service_availability_rules', 'chk_sar_capacity', 'capacity_per_slot > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('service_availability_rules');
    }
};
