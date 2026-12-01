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
        Schema::create('service_prices', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('service_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('service_area_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('scope_key', 120)
                ->storedAs("concat(ifnull(branch_id, 0), ':', ifnull(service_area_id, 0), ':', ifnull(customer_id, 0))");
            $this->money($table, 'price');
            $this->money($table, 'min_price', true);
            $table->date('effective_from');
            $table->date('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'service_id', 'scope_key', 'effective_from'], 'uq_sp_scope');
            $table->index(['tenant_id', 'branch_id'], 'idx_sp_branch');
            $table->index(['tenant_id', 'service_area_id'], 'idx_sp_area');
            $table->index(['tenant_id', 'customer_id'], 'idx_sp_customer');

            $this->tenantFk($table, 'service_id', 'services', 'fk_sp_service');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_sp_branch');
            $this->tenantFk($table, 'customer_id', 'customers', 'fk_sp_customer');

            // service_area_id -> service_areas has no FK here: that table is
            // created in a later batch (see report).
        });

        $this->addCheck('service_prices', 'chk_sp_price', 'price >= 0');
        $this->addCheck('service_prices', 'chk_sp_dates', 'effective_until is null or effective_until >= effective_from');
    }

    public function down(): void
    {
        Schema::dropIfExists('service_prices');
    }
};
