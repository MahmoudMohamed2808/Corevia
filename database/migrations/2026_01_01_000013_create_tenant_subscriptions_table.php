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
        Schema::create('tenant_subscriptions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('plan_id');
            $table->unsignedBigInteger('plan_price_id')->nullable();
            $this->state($table);
            $table->string('billing_period', 20);
            $table->unsignedBigInteger('contracted_currency_id');
            $this->money($table, 'contracted_unit_amount');
            $table->unsignedInteger('quantity')->default(1);
            $table->dateTime('starts_at', 6);
            $table->dateTime('ends_at', 6)->nullable();
            $table->dateTime('trial_ends_at', 6)->nullable();
            $table->dateTime('canceled_at', 6)->nullable();
            $table->string('cancel_reason', 255)->nullable();
            $this->timestamps6($table);

            $table->index(['tenant_id', 'status'], 'idx_tenant_subscriptions_tenant_status');
            $table->index('plan_id', 'idx_tenant_subscriptions_plan');
            $table->index('ends_at', 'idx_tenant_subscriptions_ends');

            $this->globalFk($table, 'plan_id', 'plans', 'fk_tenant_subscriptions_plan');
            $this->globalFk($table, 'plan_price_id', 'plan_prices', 'fk_tenant_subscriptions_price');
            $this->globalFk($table, 'contracted_currency_id', 'currencies', 'fk_tenant_subscriptions_currency');
        });

        $this->addCheck(
            'tenant_subscriptions',
            'chk_tenant_subscriptions_dates',
            'ends_at is null or ends_at > starts_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_subscriptions');
    }
};
