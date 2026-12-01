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
        Schema::create('customer_notes', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_id');
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->index(['tenant_id', 'customer_id', 'is_pinned'], 'idx_cn_customer');
            $table->index(['tenant_id', 'created_by_membership_id'], 'idx_cn_author');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cn_customer');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_cn_author');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notes');
    }
};
