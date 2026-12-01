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
        Schema::create('integration_logs', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('integration', 50);
            $table->string('direction', 10);
            $table->string('operation', 100)->nullable();
            $table->string('related_type', 50)->nullable();
            $this->ulidColumn($table, 'related_public_id')->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('status', 20);
            $table->text('error_message')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'integration', 'created_at'], 'idx_il_lookup');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_il_status');
            $table->index(['tenant_id', 'related_type', 'related_public_id'], 'idx_il_related');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_logs');
    }
};
