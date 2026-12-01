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
        Schema::create('customer_sites', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('name', 150);
            $table->string('contact_name', 150)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('area', 100)->nullable();
            $table->text('address')->nullable();
            $table->string('building', 100)->nullable();
            $table->string('floor', 50)->nullable();
            $table->string('apartment', 50)->nullable();
            $this->coordinates($table, 'latitude');
            $this->coordinates($table, 'longitude');
            $table->text('access_notes')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_cs_public_id');
            $table->index(['tenant_id', 'customer_id', 'is_active'], 'idx_cs_customer');
            $table->index(['tenant_id', 'branch_id'], 'idx_cs_branch');
            $table->index(['tenant_id', 'latitude', 'longitude'], 'idx_cs_geo');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cs_customer');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_cs_branch');
            $this->globalFk($table, 'country_id', 'countries', 'fk_cs_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_sites');
    }
};
