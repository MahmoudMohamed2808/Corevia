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
        Schema::create('platform_user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('assigned_by_user_id')->nullable();
            $this->timestamps6($table);

            $table->unique(['user_id', 'role_id'], 'uq_pur');
            $table->index('role_id', 'idx_pur_role');

            $this->globalFk($table, 'user_id', 'users', 'fk_pur_user');
            $this->globalFk($table, 'role_id', 'platform_roles', 'fk_pur_role');
            $this->globalFk($table, 'assigned_by_user_id', 'users', 'fk_pur_assigned_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_user_roles');
    }
};
