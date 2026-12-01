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
        Schema::create('tenant_memberships', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('user_id');
            $table->string('membership_number', 50)->nullable();
            $this->state($table);
            $table->dateTime('joined_at', 6)->nullable();
            $table->unsignedBigInteger('invited_by_user_id')->nullable();
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'membership_number', 50);

            $table->unique(['tenant_id', 'user_id'], 'uq_tm_tenant_user');
            $table->unique(['tenant_id', 'membership_number_active'], 'uq_tm_tenant_number');
            $table->index('user_id', 'idx_tm_user');
            $table->index(['tenant_id', 'status'], 'idx_tm_status');

            $this->globalFk($table, 'user_id', 'users', 'fk_tm_user');
            $this->globalFk($table, 'invited_by_user_id', 'users', 'fk_tm_invited_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenant_memberships');
    }
};
