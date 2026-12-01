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
        Schema::create('stock_transfers', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('transfer_number', 50);
            $table->unsignedBigInteger('from_warehouse_id');
            $table->unsignedBigInteger('to_warehouse_id');
            $this->state($table)->default('DRAFT');
            $table->unsignedBigInteger('requested_by_membership_id')->nullable();
            $table->unsignedBigInteger('approved_by_membership_id')->nullable();
            $table->dateTime('requested_at', 6)->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->dateTime('completed_at', 6)->nullable();
            $table->text('notes')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_str_public_id');
            $table->unique(['tenant_id', 'transfer_number'], 'uq_str_number');
            $table->index(['tenant_id', 'from_warehouse_id', 'status'], 'idx_str_from');
            $table->index(['tenant_id', 'to_warehouse_id', 'status'], 'idx_str_to');

            $this->tenantFk($table, 'from_warehouse_id', 'warehouses', 'fk_str_from');
            $this->tenantFk($table, 'to_warehouse_id', 'warehouses', 'fk_str_to');
            $this->tenantFk($table, 'requested_by_membership_id', 'tenant_memberships', 'fk_str_requested_by');
            $this->tenantFk($table, 'approved_by_membership_id', 'tenant_memberships', 'fk_str_approved_by');
        });

        $this->addCheck('stock_transfers', 'chk_str_wh', 'from_warehouse_id <> to_warehouse_id');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_transfers');
    }
};
