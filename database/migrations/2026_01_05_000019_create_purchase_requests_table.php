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
        Schema::create('purchase_requests', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('request_number', 50);
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->unsignedBigInteger('requested_by_membership_id');
            $table->date('needed_by')->nullable();
            $table->string('priority', 20)->default('NORMAL');
            $table->string('status', 20)->default('DRAFT');
            $table->unsignedBigInteger('approved_by_membership_id')->nullable();
            $table->dateTime('approved_at', 6)->nullable();
            $table->string('rejection_reason', 255)->nullable();
            $table->text('notes')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_pr_public_id');
            $table->unique(['tenant_id', 'request_number'], 'uq_pr_number');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_pr_status');
            $table->index(['tenant_id', 'branch_id'], 'idx_pr_branch');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_pr_branch');
            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_pr_warehouse');
            $this->tenantFk($table, 'requested_by_membership_id', 'tenant_memberships', 'fk_pr_requested_by');
            $this->tenantFk($table, 'approved_by_membership_id', 'tenant_memberships', 'fk_pr_approved_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_requests');
    }
};
