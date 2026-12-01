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
        Schema::create('service_package_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('service_package_id');
            $table->unsignedBigInteger('service_id');
            $this->quantity($table, 'quantity')->default(1);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'service_package_id', 'service_id'], 'uq_spi');
            $table->index(['tenant_id', 'service_id'], 'idx_spi_service');

            $this->tenantFk($table, 'service_package_id', 'service_packages', 'fk_spi_package');
            $this->tenantFk($table, 'service_id', 'services', 'fk_spi_service');
        });

        $this->addCheck('service_package_items', 'chk_spi_qty', 'quantity > 0');
    }

    public function down(): void
    {
        Schema::dropIfExists('service_package_items');
    }
};
