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
        Schema::create('exchange_rates', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('base_currency_id');
            $table->unsignedBigInteger('quote_currency_id');
            $table->decimal('rate', 20, 10);
            $table->date('effective_date');
            $table->string('source', 50)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'base_currency_id', 'quote_currency_id', 'effective_date'], 'uq_fx');
            $table->index(['tenant_id', 'effective_date'], 'idx_fx_date');

            $this->globalFk($table, 'base_currency_id', 'currencies', 'fk_fx_base');
            $this->globalFk($table, 'quote_currency_id', 'currencies', 'fk_fx_quote');
        });

        $this->addCheck('exchange_rates', 'chk_fx_rate', 'rate > 0');
        $this->addCheck('exchange_rates', 'chk_fx_pair', 'base_currency_id <> quote_currency_id');
    }

    public function down(): void
    {
        Schema::dropIfExists('exchange_rates');
    }
};
