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
        Schema::create('stock_adjustments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('adjustment_number', 50);
            $table->unsignedBigInteger('warehouse_id');
            $table->string('reason_code', 30);
            $table->string('status', 20)->default('DRAFT');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->unsignedBigInteger('posted_by_membership_id')->nullable();
            $table->dateTime('posted_at', 6)->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_sadj_public_id');
            $table->unique(['tenant_id', 'adjustment_number'], 'uq_sadj_number');
            $table->index(['tenant_id', 'warehouse_id', 'status'], 'idx_sadj_warehouse');

            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_sadj_warehouse');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_sadj_created_by');
            $this->tenantFk($table, 'posted_by_membership_id', 'tenant_memberships', 'fk_sadj_posted_by');
        });

        $this->addCheck(
            'stock_adjustments',
            'chk_sadj_posted',
            "status <> 'POSTED' or posted_at is not null",
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustments');
    }
};
