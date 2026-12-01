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
        Schema::create('visit_checklist_results', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('visit_id');
            $table->unsignedBigInteger('checklist_template_item_id');
            $table->boolean('value_bool')->nullable();
            $table->text('value_text')->nullable();
            $this->quantity($table, 'value_number', true);
            $table->json('value_json')->nullable();
            $table->unsignedBigInteger('attachment_id')->nullable();
            $table->boolean('is_failed')->default(false);
            $table->string('notes', 255)->nullable();
            $table->dateTime('completed_at', 6)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'visit_id', 'checklist_template_item_id'], 'uq_vcr');
            $table->index(['tenant_id', 'checklist_template_item_id'], 'idx_vcr_item');

            $this->tenantFk($table, 'visit_id', 'visits', 'fk_vcr_visit');
            $this->tenantFk($table, 'checklist_template_item_id', 'checklist_template_items', 'fk_vcr_item');
            // attachment_id FK is deferred to Part 14 (fk_vcr_attachment).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('visit_checklist_results');
    }
};
