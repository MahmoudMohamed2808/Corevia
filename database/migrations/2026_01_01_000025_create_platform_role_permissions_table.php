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
        Schema::create('platform_role_permissions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $this->timestamps6($table);

            $table->unique(['role_id', 'permission_id'], 'uq_prp');
            $table->index('permission_id', 'idx_prp_permission');

            $this->globalFk($table, 'role_id', 'platform_roles', 'fk_prp_role');
            $this->globalFk($table, 'permission_id', 'platform_permissions', 'fk_prp_permission');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_role_permissions');
    }
};
