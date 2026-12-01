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
        Schema::create('export_jobs', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('requested_by_membership_id');
            $table->string('report_key', 100);
            $table->string('format', 10);
            $table->json('filters')->nullable();
            $table->string('status', 20)->default('QUEUED');
            $table->unsignedInteger('rows_count')->nullable();
            $table->unsignedBigInteger('file_attachment_id')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('started_at', 6)->nullable();
            $table->dateTime('completed_at', 6)->nullable();
            $table->dateTime('expires_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_ej_public_id');
            $table->index(['tenant_id', 'status', 'created_at'], 'idx_ej_status');
            $table->index(['tenant_id', 'requested_by_membership_id'], 'idx_ej_requester');

            $this->tenantFk($table, 'requested_by_membership_id', 'tenant_memberships', 'fk_ej_requester');
            $this->tenantFk($table, 'file_attachment_id', 'attachments', 'fk_ej_file');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('export_jobs');
    }
};
