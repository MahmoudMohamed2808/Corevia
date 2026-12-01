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
        Schema::create('plan_prices', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('currency_id');
            $table->unsignedBigInteger('country_id')->nullable();
            $table->unsignedBigInteger('country_scope_id')->storedAs('ifnull(country_id, 0)');
            $table->string('billing_period', 20);
            $this->money($table, 'amount');
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique(
                ['plan_id', 'billing_period', 'currency_id', 'country_scope_id', 'effective_from'],
                'uq_plan_prices',
            );
            $table->index('currency_id', 'idx_plan_prices_currency');

            $this->globalFk($table, 'plan_id', 'plans', 'fk_plan_prices_plan');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_plan_prices_currency');
            $this->globalFk($table, 'country_id', 'countries', 'fk_plan_prices_country');
        });

        $this->addCheck(
            'plan_prices',
            'chk_plan_prices_period',
            'effective_until is null or effective_until >= effective_from',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_prices');
    }
};
