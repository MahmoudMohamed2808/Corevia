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
        Schema::create('customer_users', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('customer_id');
            $table->unsignedBigInteger('user_id');
            $this->state($table)->default('INVITED');
            $table->boolean('can_see_billing')->default(true);
            $table->boolean('can_create_bookings')->default(true);
            $table->boolean('can_view_assets')->default(true);
            $table->dateTime('invited_at', 6)->nullable();
            $table->dateTime('activated_at', 6)->nullable();
            $table->dateTime('last_login_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_cu_public_id');
            $table->unique(['tenant_id', 'customer_id', 'user_id'], 'uq_cu_scope');
            $table->index('user_id', 'idx_cu_user');
            $table->index(['tenant_id', 'status'], 'idx_cu_status');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cu_customer');
            $this->globalFk($table, 'user_id', 'users', 'fk_cu_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_users');
    }
};
