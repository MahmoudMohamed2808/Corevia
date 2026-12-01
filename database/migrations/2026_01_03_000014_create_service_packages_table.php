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
        Schema::create('service_packages', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('code', 50);
            $table->string('name', 200);
            $table->text('description')->nullable();
            $this->money($table, 'package_price');
            $table->unsignedBigInteger('tax_rate_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_spkg_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_spkg_code');
            $table->index(['tenant_id', 'tax_rate_id'], 'idx_spkg_tax');

            $this->tenantFk($table, 'tax_rate_id', 'tax_rates', 'fk_spkg_tax');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_packages');
    }
};
