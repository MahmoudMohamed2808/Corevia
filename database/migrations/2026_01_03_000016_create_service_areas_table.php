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
        Schema::create('service_areas', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('name', 150);
            $table->string('city', 100)->nullable();
            $table->string('area', 100)->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->json('polygon')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_sa_area_public_id');
            $table->index(['tenant_id', 'city', 'area'], 'idx_sa_area_lookup');

            $this->globalFk($table, 'country_id', 'countries', 'fk_sa_area_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_areas');
    }
};
