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
        Schema::create('accounting_periods', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('fiscal_year_id');
            $table->unsignedTinyInteger('period_number');
            $table->string('name', 60)->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->default('OPEN');
            $table->dateTime('closed_at', 6)->nullable();
            $table->unsignedBigInteger('closed_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'fiscal_year_id', 'period_number'], 'uq_ap_period');
            $table->index(['tenant_id', 'starts_on', 'ends_on'], 'idx_ap_dates');

            $this->tenantFk($table, 'fiscal_year_id', 'fiscal_years', 'fk_ap_fy');
            $this->tenantFk($table, 'closed_by_membership_id', 'tenant_memberships', 'fk_ap_closed_by');
        });

        $this->addCheck('accounting_periods', 'chk_ap_dates', 'ends_on >= starts_on');
        $this->addCheck('accounting_periods', 'chk_ap_number', 'period_number between 1 and 12');
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_periods');
    }
};
