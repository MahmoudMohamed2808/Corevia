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
        Schema::create('sync_conflicts', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('sync_operation_id');
            $table->string('entity_type', 100);
            $this->ulidColumn($table, 'entity_public_id');
            $table->string('conflict_type', 100);
            $table->json('server_snapshot')->nullable();
            $table->json('client_snapshot')->nullable();
            $table->string('resolution_strategy', 50)->nullable();
            $table->unsignedBigInteger('resolved_by_user_id')->nullable();
            $table->dateTime('resolved_at', 6)->nullable();
            $this->state($table, 'status')->default('OPEN');
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'sync_operation_id'], 'idx_sc_operation');
            $table->index(['tenant_id', 'entity_type', 'entity_public_id'], 'idx_sc_entity');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_sc_status');
            $table->index(['tenant_id', 'resolved_by_user_id'], 'idx_sc_resolver');

            $this->tenantFk($table, 'sync_operation_id', 'sync_operations', 'fk_sc_operation');
            $this->globalFk($table, 'resolved_by_user_id', 'users', 'fk_sc_resolver');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_conflicts');
    }
};
