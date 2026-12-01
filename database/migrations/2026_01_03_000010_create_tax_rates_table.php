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
        Schema::create('tax_rates', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('tax_type', 20)->default('VAT');
            $this->percent($table, 'rate_percent');
            $table->boolean('is_inclusive')->default(false);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_until')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'code_active'], 'uq_tr_code');
            $table->index(['tenant_id', 'is_active'], 'idx_tr_active');
        });

        $this->addCheck('tax_rates', 'chk_tr_rate', 'rate_percent >= 0 and rate_percent <= 100');
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};
