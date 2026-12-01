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
        Schema::create('tenant_usage_metrics', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('metric_code', 60);
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('value', 20, 4)->default(0);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'metric_code', 'period_start'], 'uq_tum');
            $table->index(['tenant_id', 'period_start'], 'idx_tum_period');
        });

        $this->addCheck('tenant_usage_metrics', 'chk_tum_period', 'period_end >= period_start');
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_usage_metrics');
    }
};
