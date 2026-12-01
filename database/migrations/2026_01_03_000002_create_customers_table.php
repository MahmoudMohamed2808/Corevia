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
        Schema::create('customers', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('customer_type_id')->nullable();
            $table->string('kind', 20);
            $table->string('name', 200);
            $table->string('legal_name', 200)->nullable();
            $table->string('tax_registration_number', 100)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('national_id', 30)->nullable();
            $this->money($table, 'credit_limit', true);
            $table->unsignedSmallInteger('payment_terms_days')->default(0);
            $table->unsignedBigInteger('default_branch_id')->nullable();
            $this->state($table)->default('ACTIVE');
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_customers_public_id');
            $table->index(['tenant_id', 'phone'], 'idx_customers_phone');
            $table->index(['tenant_id', 'email'], 'idx_customers_email');
            $table->index(['tenant_id', 'tax_registration_number'], 'idx_customers_tax');
            $table->index(['tenant_id', 'name'], 'idx_customers_name');
            $table->index(['tenant_id', 'status'], 'idx_customers_status');
            $table->index(['tenant_id', 'default_branch_id'], 'idx_customers_branch');
            $table->index(['tenant_id', 'customer_type_id'], 'idx_customers_type');

            $this->tenantFk($table, 'customer_type_id', 'customer_types', 'fk_customers_type');
            $this->tenantFk($table, 'default_branch_id', 'branches', 'fk_customers_branch');
        });

        $this->addCheck('customers', 'chk_customers_kind', "kind in ('INDIVIDUAL', 'COMPANY', 'ENTITY')");
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
