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
        Schema::create('manufacturers', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('name', 150);
            $table->unsignedBigInteger('country_id')->nullable();
            $table->string('website', 200)->nullable();
            $table->string('support_phone', 30)->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_mf_public_id');
            $table->index(['tenant_id', 'name'], 'idx_mf_name');

            $this->globalFk($table, 'country_id', 'countries', 'fk_mf_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('manufacturers');
    }
};
