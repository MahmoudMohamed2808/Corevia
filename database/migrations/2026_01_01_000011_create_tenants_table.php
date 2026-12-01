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
        Schema::create('tenants', function (Blueprint $table): void {
            $table->id();
            $this->ulidColumn($table);
            $table->string('code', 50);
            $table->string('name', 200);
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_registration_number', 100)->nullable();
            $table->unsignedBigInteger('country_id');
            $this->state($table);
            $table->dateTime('trial_ends_at', 6)->nullable();
            $table->dateTime('activated_at', 6)->nullable();
            $table->dateTime('suspended_at', 6)->nullable();
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique('public_id', 'uq_tenants_public_id');
            $table->unique('code_active', 'uq_tenants_code');
            $table->index('status', 'idx_tenants_status');
            $table->index('country_id', 'idx_tenants_country');

            $this->globalFk($table, 'country_id', 'countries', 'fk_tenants_country');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
