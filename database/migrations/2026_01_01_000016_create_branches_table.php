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
        Schema::create('branches', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->unsignedBigInteger('country_id');
            $table->string('city', 100)->nullable();
            $table->text('address')->nullable();
            $this->coordinates($table, 'latitude');
            $this->coordinates($table, 'longitude');
            $table->boolean('is_main')->default(false);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_branches_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_branches_tenant_code');
            $table->index('country_id', 'idx_branches_country');
            $table->index(['tenant_id', 'is_active'], 'idx_branches_active');
            $table->index(['tenant_id', 'is_main'], 'idx_branches_main');

            $this->globalFk($table, 'country_id', 'countries', 'fk_branches_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branches');
    }
};
