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
        Schema::create('role_permissions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $this->timestamps6($table);

            $table->unique(['tenant_id', 'role_id', 'permission_id'], 'uq_role_permissions');
            $table->index(['tenant_id', 'permission_id'], 'idx_rp_permission');

            $this->tenantFk($table, 'role_id', 'roles', 'fk_rp_role');
            $this->globalFk($table, 'permission_id', 'permissions', 'fk_rp_permission');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('role_permissions');
    }
};
