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
        Schema::create('customer_agreements', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('agreement_number', 50);
            $table->string('title', 200);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $this->state($table)->default('DRAFT');
            $table->unsignedSmallInteger('sla_response_hours')->nullable();
            $table->unsignedSmallInteger('sla_resolution_hours')->nullable();
            $this->percent($table, 'discount_percent', true);
            $table->unsignedSmallInteger('payment_terms_days')->nullable();
            $table->boolean('auto_renew')->default(false);
            $table->dateTime('signed_at', 6)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'agreement_number', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_cag_public_id');
            $table->unique(['tenant_id', 'agreement_number_active'], 'uq_cag_number');
            $table->index(['tenant_id', 'customer_id', 'status'], 'idx_cag_customer');
            $table->index(['tenant_id', 'ends_on'], 'idx_cag_dates');
            $table->index(['tenant_id', 'branch_id'], 'idx_cag_branch');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cag_customer');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_cag_branch');
        });

        $this->addCheck('customer_agreements', 'chk_cag_dates', 'ends_on is null or ends_on >= starts_on');
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_agreements');
    }
};
