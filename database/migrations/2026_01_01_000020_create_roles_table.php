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
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('code', 100);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_system')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 100);

            $table->unique(['tenant_id', 'public_id'], 'uq_roles_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_roles_tenant_code');
            $table->index(['tenant_id', 'created_by_membership_id'], 'idx_roles_membership');
            $table->index(['tenant_id', 'is_active'], 'idx_roles_active');

            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_roles_created_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
