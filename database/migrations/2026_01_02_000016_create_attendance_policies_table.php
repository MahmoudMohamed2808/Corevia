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
        Schema::create('attendance_policies', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('code', 50);
            $table->string('name', 150);
            $table->unsignedSmallInteger('grace_period_minutes')->default(0);
            $table->unsignedSmallInteger('early_check_in_minutes')->default(30);
            $table->unsignedSmallInteger('late_after_minutes')->default(0);
            $table->boolean('allow_offline_attendance')->default(true);
            $table->unsignedInteger('max_offline_age_minutes')->nullable();
            $table->boolean('require_location')->default(false);
            $table->decimal('max_location_accuracy_meters', 8, 2)->nullable();
            $table->boolean('auto_close_missing_checkout')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_ap_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_ap_code');
            $table->index(['tenant_id', 'is_active'], 'idx_ap_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_policies');
    }
};
