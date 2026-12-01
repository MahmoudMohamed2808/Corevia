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
        Schema::create('sync_server_events', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('sequence_number');
            $table->string('entity_type', 100);
            $this->ulidColumn($table, 'entity_public_id');
            $table->string('event_type', 100);
            $table->json('payload')->nullable();
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'sequence_number'], 'uq_sse_tenant_seq');
            $table->index(['tenant_id', 'entity_type', 'entity_public_id'], 'idx_sse_entity');
            $table->index(['tenant_id', 'created_at'], 'idx_sse_created');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_server_events');
    }
};
