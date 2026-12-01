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
        Schema::create('customer_addresses', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_id');
            $table->string('address_type', 20)->default('BILLING');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('city', 100)->nullable();
            $table->string('area', 100)->nullable();
            $table->text('address');
            $table->string('postal_code', 20)->nullable();
            $table->boolean('is_default')->default(false);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'customer_id'], 'idx_ca_customer');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_ca_customer');
            $this->globalFk($table, 'country_id', 'countries', 'fk_ca_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
