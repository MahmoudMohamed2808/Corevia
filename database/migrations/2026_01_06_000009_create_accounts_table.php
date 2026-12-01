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
        Schema::create('accounts', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 30);
            $table->string('name', 200);
            $table->string('account_type', 20);
            $table->string('normal_balance', 10);
            $table->boolean('is_control')->default(false);
            $table->boolean('is_postable')->default(true);
            $table->unsignedBigInteger('currency_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('description', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_acc_public_id');
            $table->unique(['tenant_id', 'code'], 'uq_acc_code');
            $table->index(['tenant_id', 'parent_id'], 'idx_acc_parent');
            $table->index(['tenant_id', 'account_type', 'is_active'], 'idx_acc_type');

            $this->tenantFk($table, 'parent_id', 'accounts', 'fk_acc_parent');
        });

        $this->addCheck(
            'accounts',
            'chk_acc_type',
            "account_type in ('ASSET','LIABILITY','EQUITY','REVENUE','EXPENSE')",
        );
        $this->addCheck('accounts', 'chk_acc_normal', "normal_balance in ('DEBIT','CREDIT')");
    }

    public function down(): void
    {
        Schema::dropIfExists('accounts');
    }
};
