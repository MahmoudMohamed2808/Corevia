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
        Schema::create('tenant_settings', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('default_currency_id');
            $this->asciiColumn($table, 'timezone', 64)->default('Africa/Cairo');
            $table->string('locale', 10)->default('ar');
            $table->string('date_format', 30)->nullable();
            $table->string('booking_mode', 20)->default('APPROVAL');
            $table->unsignedTinyInteger('financial_year_start_month')->default(1);
            $table->boolean('allow_multi_currency')->default(false);
            $table->json('settings')->nullable();
            $this->timestamps6($table);

            $table->unique('tenant_id', 'uq_tenant_settings_tenant');
            $table->index('default_currency_id', 'idx_tenant_settings_currency');
            $table->index('timezone', 'idx_tenant_settings_timezone');

            $this->globalFk($table, 'default_currency_id', 'currencies', 'fk_tenant_settings_currency');
            $this->globalFk($table, 'timezone', 'timezones', 'fk_tenant_settings_timezone', 'name');
        });

        $this->addCheck(
            'tenant_settings',
            'chk_tenant_settings_booking_mode',
            "booking_mode in ('APPROVAL','DIRECT','BOTH')",
        );
        $this->addCheck(
            'tenant_settings',
            'chk_tenant_settings_fy',
            'financial_year_start_month between 1 and 12',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_settings');
    }
};
