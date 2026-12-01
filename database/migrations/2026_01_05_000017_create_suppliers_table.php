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
        Schema::create('suppliers', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('code', 50);
            $table->string('name', 200);
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_registration_number', 100)->nullable();
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->unsignedSmallInteger('payment_terms_days')->default(0);
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('address')->nullable();
            $table->string('status', 20)->default('ACTIVE');
            $table->text('notes')->nullable();
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_sup_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_sup_code');
            $table->index(['tenant_id', 'name'], 'idx_sup_name');
            $table->index(['tenant_id', 'status'], 'idx_sup_status');

            $this->globalFk($table, 'currency_id', 'currencies', 'fk_sup_currency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('suppliers');
    }
};
