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
        Schema::create('notification_deliveries', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('notification_template_id')->nullable();
            $table->string('channel', 20);
            $table->string('recipient_type', 50);
            $table->unsignedBigInteger('recipient_id');
            $table->string('recipient_address', 190)->nullable();
            $table->string('subject', 255)->nullable();
            $table->text('body')->nullable();
            $table->string('related_type', 50)->nullable();
            $this->ulidColumn($table, 'related_public_id')->nullable();
            $table->string('status', 20)->default('QUEUED');
            $table->string('provider_message_id', 150)->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('scheduled_at', 6)->nullable();
            $table->dateTime('sent_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_nd_public_id');
            $table->index(['tenant_id', 'status', 'scheduled_at'], 'idx_nd_status');
            $table->index(['tenant_id', 'recipient_type', 'recipient_id'], 'idx_nd_recipient');
            $table->index(['tenant_id', 'related_type', 'related_public_id'], 'idx_nd_related');

            $this->tenantFk($table, 'notification_template_id', 'notification_templates', 'fk_nd_template');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
    }
};
