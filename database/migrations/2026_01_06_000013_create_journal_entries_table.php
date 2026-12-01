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
        Schema::create('journal_entries', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('entry_number', 50);
            $table->date('entry_date');
            $table->unsignedBigInteger('accounting_period_id')->nullable();
            $table->string('source_type', 50);
            $this->ulidColumn($table, 'source_public_id')->nullable();
            $table->string('description', 255);
            $this->money($table, 'total_debit')->default(0);
            $this->money($table, 'total_credit')->default(0);
            $table->unsignedBigInteger('currency_id');
            $table->decimal('exchange_rate', 20, 10)->default(1);
            $table->string('status', 20)->default('DRAFT');
            $table->unsignedBigInteger('reversal_of_entry_id')->nullable();
            $table->dateTime('posted_at', 6)->nullable();
            $table->unsignedBigInteger('posted_by_membership_id')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_je_public_id');
            $table->unique(['tenant_id', 'entry_number'], 'uq_je_number');
            $table->index(['tenant_id', 'entry_date', 'status'], 'idx_je_date');
            $table->index(['tenant_id', 'source_type', 'source_public_id'], 'idx_je_source');
            $table->index(['tenant_id', 'accounting_period_id'], 'idx_je_period');
            $table->index(['tenant_id', 'reversal_of_entry_id'], 'idx_je_reversal');

            $this->tenantFk($table, 'accounting_period_id', 'accounting_periods', 'fk_je_period');
            $this->globalFk($table, 'currency_id', 'currencies', 'fk_je_currency');
            $this->tenantFk($table, 'reversal_of_entry_id', 'journal_entries', 'fk_je_reversal');
            $this->tenantFk($table, 'posted_by_membership_id', 'tenant_memberships', 'fk_je_posted_by');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_je_created_by');
        });

        $this->addCheck('journal_entries', 'chk_je_balanced', 'total_debit = total_credit');
        $this->addCheck('journal_entries', 'chk_je_posted', "status <> 'POSTED' or posted_at is not null");
    }

    public function down(): void
    {
        Schema::dropIfExists('journal_entries');
    }
};
