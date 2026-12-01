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
        Schema::create('assets', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('asset_code', 50);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('customer_site_id')->nullable();
            $table->unsignedBigInteger('asset_category_id')->nullable();
            $table->unsignedBigInteger('asset_model_id')->nullable();
            $table->string('serial_number', 120)->nullable();
            $table->string('name', 200)->nullable();
            $table->string('ownership', 20)->default('CUSTOMER');
            $table->string('location_note', 255)->nullable();
            $table->date('installed_at')->nullable();
            $table->date('purchased_at')->nullable();
            $this->money($table, 'purchase_cost', true);
            $table->date('warranty_starts_at')->nullable();
            $table->date('warranty_ends_at')->nullable();
            $table->unsignedSmallInteger('expected_life_months')->nullable();
            $this->state($table)->default('ACTIVE');
            $this->ulidColumn($table, 'qr_token')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_assets_public_id');
            $table->unique(['tenant_id', 'asset_code'], 'uq_assets_code');
            $table->unique(['tenant_id', 'serial_number'], 'uq_assets_serial');
            $table->unique(['tenant_id', 'qr_token'], 'uq_assets_qr');
            $table->index(['tenant_id', 'customer_id', 'status'], 'idx_assets_customer');
            $table->index(['tenant_id', 'customer_site_id'], 'idx_assets_site');
            $table->index(['tenant_id', 'asset_model_id'], 'idx_assets_model');
            $table->index(['tenant_id', 'warranty_ends_at'], 'idx_assets_warranty');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_assets_customer');
            $this->tenantFk($table, 'customer_site_id', 'customer_sites', 'fk_assets_site');
            $this->tenantFk($table, 'asset_category_id', 'asset_categories', 'fk_assets_category');
            $this->tenantFk($table, 'asset_model_id', 'asset_models', 'fk_assets_model');
        });

        $this->addCheck(
            'assets',
            'chk_assets_warranty',
            'warranty_ends_at is null or warranty_starts_at is null or warranty_ends_at >= warranty_starts_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('assets');
    }
};
