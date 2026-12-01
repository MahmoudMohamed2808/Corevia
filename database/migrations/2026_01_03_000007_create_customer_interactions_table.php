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
        Schema::create('customer_interactions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_id');
            $this->state($table, 'interaction_type');
            $table->string('direction', 10)->nullable();
            $table->string('subject', 255)->nullable();
            $table->text('body')->nullable();
            $table->dateTime('occurred_at', 6);
            $table->string('related_type', 100)->nullable();
            $this->ulidColumn($table, 'related_public_id')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'customer_id', 'occurred_at'], 'idx_ci_customer');
            $table->index(['tenant_id', 'interaction_type'], 'idx_ci_type');
            $table->index(['tenant_id', 'related_type', 'related_public_id'], 'idx_ci_related');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_ci_customer');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_ci_author');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_interactions');
    }
};
