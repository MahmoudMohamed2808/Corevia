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
        Schema::create('stock_counts', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('count_number', 50);
            $table->unsignedBigInteger('warehouse_id');
            $table->string('scope', 20)->default('FULL');
            $table->string('status', 20)->default('DRAFT');
            $table->dateTime('started_at', 6)->nullable();
            $table->dateTime('completed_at', 6)->nullable();
            $table->unsignedBigInteger('posted_by_membership_id')->nullable();
            $table->text('notes')->nullable();
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_scnt_public_id');
            $table->unique(['tenant_id', 'count_number'], 'uq_scnt_number');
            $table->index(['tenant_id', 'warehouse_id', 'status'], 'idx_scnt_warehouse');

            $this->tenantFk($table, 'warehouse_id', 'warehouses', 'fk_scnt_warehouse');
            $this->tenantFk($table, 'posted_by_membership_id', 'tenant_memberships', 'fk_scnt_posted_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_counts');
    }
};
