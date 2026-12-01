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
        Schema::create('asset_maintenance_plans', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('asset_id');
            $table->unsignedBigInteger('service_id')->nullable();
            $table->string('name', 150);
            $table->string('interval_type', 20);
            $table->unsignedSmallInteger('interval_value');
            $table->date('last_performed_at')->nullable();
            $table->date('next_due_at')->nullable();
            $table->boolean('auto_create_work_order')->default(true);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_amp_public_id');
            $table->index(['tenant_id', 'asset_id', 'is_active'], 'idx_amp_asset');
            $table->index(['tenant_id', 'next_due_at', 'is_active'], 'idx_amp_due');

            $this->tenantFk($table, 'asset_id', 'assets', 'fk_amp_asset');
            $this->tenantFk($table, 'service_id', 'services', 'fk_amp_service');
        });

        $this->addCheck('asset_maintenance_plans', 'chk_amp_interval', 'interval_value > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_maintenance_plans');
    }
};
