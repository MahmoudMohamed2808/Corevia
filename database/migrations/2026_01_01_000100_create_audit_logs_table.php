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
        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->unsignedBigInteger('actor_user_id')->nullable();
            $table->unsignedBigInteger('actor_membership_id')->nullable();
            $table->string('action', 100);
            $table->string('module', 80)->nullable();
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->char('subject_public_id', 26)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->dateTime('occurred_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'occurred_at'], 'idx_al_tenant_time');
            $table->index(['tenant_id', 'subject_type', 'subject_public_id'], 'idx_al_subject');
            $table->index(['tenant_id', 'actor_user_id', 'occurred_at'], 'idx_al_actor');
            $table->index(['tenant_id', 'action', 'occurred_at'], 'idx_al_action');
            $table->foreign('tenant_id', 'fk_al_tenant')
                ->references('id')->on('tenants')
                ->restrictOnDelete()->restrictOnUpdate();
        });

        $this->addCheck(
            'audit_logs',
            'chk_al_subject',
            'subject_type is null or subject_public_id is not null',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
