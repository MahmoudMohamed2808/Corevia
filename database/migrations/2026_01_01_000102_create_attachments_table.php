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
        Schema::create('attachments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('media_id')->nullable();
            $table->string('attachable_type', 100);
            $this->ulidColumn($table, 'attachable_public_id');
            $table->unsignedBigInteger('document_category_id')->nullable();
            $table->string('original_name', 255);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('size_bytes')->nullable();
            $table->string('visibility', 20)->default('PRIVATE');
            $table->unsignedBigInteger('uploaded_by_user_id')->nullable();
            $table->unsignedBigInteger('uploaded_by_membership_id')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('notes', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->unique(['tenant_id', 'public_id'], 'uq_att_public_id');
            $table->index(['tenant_id', 'attachable_type', 'attachable_public_id'], 'idx_att_subject');
            $table->index('media_id', 'idx_att_media');
            $table->index(['tenant_id', 'document_category_id'], 'idx_att_category');
            $table->index(['tenant_id', 'expires_at'], 'idx_att_expiry');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_att_branch');
            $this->tenantFk($table, 'document_category_id', 'document_categories', 'fk_att_category');
        });

        // media_id intentionally has no FK until spatie/laravel-medialibrary
        // is installed; its `media` table does not exist yet.
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
    }
};
