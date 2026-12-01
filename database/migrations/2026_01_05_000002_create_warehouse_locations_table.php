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
        Schema::create('warehouse_locations', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('warehouse_id');
            $table->string('code', 50);
            $table->string('name', 150)->nullable();
            $table->string('barcode', 100)->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'warehouse_id', 'code'], 'uq_wl');
            $table->index(['tenant_id', 'barcode'], 'idx_wl_barcode');

            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_wl_warehouse');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouse_locations');
    }
};
