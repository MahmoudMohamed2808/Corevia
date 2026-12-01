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
        Schema::create('membership_role_assignments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('tenant_membership_id');
            $table->unsignedBigInteger('role_id');
            $table->string('scope_type', 20);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('scope_branch_id')->storedAs('ifnull(branch_id, 0)');
            $table->unsignedBigInteger('assigned_by_membership_id')->nullable();
            $table->dateTime('starts_at', 6)->nullable();
            $table->dateTime('expires_at', 6)->nullable();
            $table->dateTime('revoked_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(
                ['tenant_id', 'tenant_membership_id', 'role_id', 'scope_type', 'scope_branch_id'],
                'uq_mra_scope',
            );
            $table->index(['tenant_id', 'tenant_membership_id'], 'idx_mra_membership');
            $table->index(['tenant_id', 'role_id'], 'idx_mra_role');
            $table->index(['tenant_id', 'branch_id'], 'idx_mra_branch');
            $table->index(['tenant_id', 'revoked_at', 'expires_at'], 'idx_mra_validity');

            $this->tenantFk($table, 'tenant_membership_id', 'tenant_memberships', 'fk_mra_membership');
            $this->tenantFk($table, 'role_id', 'roles', 'fk_mra_role');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_mra_branch');
            $this->tenantFk($table, 'assigned_by_membership_id', 'tenant_memberships', 'fk_mra_assigned_by');
        });

        $this->addCheck(
            'membership_role_assignments',
            'chk_mra_scope',
            "(scope_type = 'TENANT' and branch_id is null) or (scope_type = 'BRANCH' and branch_id is not null)",
        );
        $this->addCheck(
            'membership_role_assignments',
            'chk_mra_dates',
            'expires_at is null or starts_at is null or expires_at > starts_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('membership_role_assignments');
    }
};
