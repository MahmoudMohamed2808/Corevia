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
        Schema::create('asset_warranties', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('asset_id');
            $table->string('warranty_type', 20)->default('MANUFACTURER');
            $table->string('provider_name', 150)->nullable();
            $table->string('policy_number', 100)->nullable();
            $table->date('starts_at');
            $table->date('ends_at');
            $table->text('terms')->nullable();
            $table->string('claim_phone', 30)->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'asset_id'], 'idx_aw_asset');
            $table->index(['tenant_id', 'ends_at'], 'idx_aw_expiry');

            $this->tenantFk($table, 'asset_id', 'assets', 'fk_aw_asset');
        });

        $this->addCheck('asset_warranties', 'chk_aw_dates', 'ends_at >= starts_at');
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_warranties');
    }
};
