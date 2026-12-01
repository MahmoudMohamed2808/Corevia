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
        Schema::create('asset_models', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('manufacturer_id')->nullable();
            $table->unsignedBigInteger('asset_category_id')->nullable();
            $table->string('model_number', 100);
            $table->string('name', 150)->nullable();
            $table->unsignedSmallInteger('expected_life_months')->nullable();
            $table->unsignedSmallInteger('warranty_months')->nullable();
            $table->json('specs')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_am_public_id');
            $table->unique(['tenant_id', 'manufacturer_id', 'model_number'], 'uq_am_model');
            $table->index(['tenant_id', 'asset_category_id'], 'idx_am_category');

            $this->tenantFk($table, 'manufacturer_id', 'manufacturers', 'fk_am_manufacturer');
            $this->tenantFk($table, 'asset_category_id', 'asset_categories', 'fk_am_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('asset_models');
    }
};
