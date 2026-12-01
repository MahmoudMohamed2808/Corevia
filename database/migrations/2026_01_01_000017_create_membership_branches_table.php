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
        Schema::create('membership_branches', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('tenant_membership_id');
            $table->unsignedBigInteger('branch_id');
            $table->boolean('is_default')->default(false);
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'tenant_membership_id', 'branch_id'], 'uq_mb_scope');
            $table->index(['tenant_id', 'branch_id'], 'idx_mb_branch');

            $this->tenantFk($table, 'tenant_membership_id', 'tenant_memberships', 'fk_mb_membership');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_mb_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_branches');
    }
};
