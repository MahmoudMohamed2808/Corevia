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
        Schema::create('sync_operations', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('sync_batch_id');
            $table->unsignedBigInteger('device_id');
            $table->char('operation_uuid', 36)->charset('ascii')->collation('ascii_bin');
            $table->unsignedBigInteger('sequence_number');
            $table->string('entity_type', 100);
            $this->ulidColumn($table, 'entity_public_id');
            $table->string('operation_type', 50);
            $table->json('payload');
            $table->dateTime('client_created_at', 6)->nullable();
            $table->dateTime('server_received_at', 6);
            $table->dateTime('processed_at', 6)->nullable();
            $this->state($table, 'status');
            $this->state($table, 'result_status')->nullable();
            $table->json('result_payload')->nullable();
            $table->string('error_code', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_so_public_id');
            $table->unique(['tenant_id', 'operation_uuid'], 'uq_so_operation_uuid');
            $table->unique(['tenant_id', 'device_id', 'sequence_number'], 'uq_so_device_sequence');
            $table->index(['tenant_id', 'sync_batch_id'], 'idx_so_batch');
            $table->index(['tenant_id', 'entity_type', 'entity_public_id'], 'idx_so_entity');
            $table->index(['tenant_id', 'status'], 'idx_so_status');
            $table->index(['tenant_id', 'server_received_at'], 'idx_so_received');

            $this->tenantFk($table, 'sync_batch_id', 'sync_batches', 'fk_so_batch');
            $this->tenantFk($table, 'device_id', 'devices', 'fk_so_device');
        });

        $this->addCheck(
            'sync_operations',
            'chk_so_sequence',
            'sequence_number > 0',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_operations');
    }
};
