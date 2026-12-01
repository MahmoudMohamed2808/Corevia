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
        Schema::create('webhook_deliveries', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('webhook_id');
            $table->string('event_type', 100);
            $table->json('payload');
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->text('response_body')->nullable();
            $table->string('status', 20)->default('PENDING');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('next_retry_at', 6)->nullable();
            $table->dateTime('delivered_at', 6)->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'webhook_id', 'created_at'], 'idx_wd_webhook');
            $table->index(['tenant_id', 'status', 'next_retry_at'], 'idx_wd_status');

            $this->tenantFk($table, 'webhook_id', 'webhooks', 'fk_wd_webhook');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
    }
};
