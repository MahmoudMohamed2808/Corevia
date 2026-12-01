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
        Schema::create('tenant_subscription_addons', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('tenant_subscription_id');
            $table->unsignedBigInteger('addon_id');
            $table->unsignedBigInteger('addon_price_id')->nullable();
            $this->state($table)->default('ACTIVE');
            $table->unsignedInteger('quantity')->default(1);
            $table->unsignedBigInteger('contracted_currency_id');
            $this->money($table, 'contracted_unit_amount');
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6)->nullable();
            $table->dateTime('canceled_at', 6)->nullable();
            $this->timestamps6($table);

            $table->unique(
                ['tenant_id', 'tenant_subscription_id', 'addon_id', 'starts_at'],
                'uq_tsa_scope',
            );
            $table->index('addon_id', 'idx_tsa_addon');

            $this->tenantFk($table, 'tenant_subscription_id', 'tenant_subscriptions', 'fk_tsa_subscription');
            $this->globalFk($table, 'addon_id', 'addons', 'fk_tsa_addon');
            $this->globalFk($table, 'addon_price_id', 'addon_prices', 'fk_tsa_price');
            $this->globalFk($table, 'contracted_currency_id', 'currencies', 'fk_tsa_currency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_subscription_addons');
    }
};
