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
        Schema::create('work_order_status_history', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('work_order_id');
            $this->state($table, 'from_status')->nullable();
            $this->state($table, 'to_status');
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('changed_by_membership_id')->nullable();
            $table->unsignedBigInteger('changed_by_user_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'work_order_id', 'created_at'], 'idx_wsh_wo');
            $table->index(['tenant_id', 'to_status', 'created_at'], 'idx_wsh_to_status');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_wsh_wo');
            $this->tenantFk($table, 'changed_by_membership_id', 'tenant_memberships', 'fk_wsh_membership');
            $this->globalFk($table, 'changed_by_user_id', 'users', 'fk_wsh_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_status_history');
    }
};
