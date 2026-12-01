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
        Schema::create('checklist_template_items', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('checklist_template_id');
            $table->string('label', 255);
            $table->string('input_type', 20)->default('BOOLEAN');
            $table->json('options')->nullable();
            $table->boolean('is_required')->default(false);
            $table->boolean('requires_photo')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'checklist_template_id', 'sort_order'], 'uq_ctli');

            $this->tenantFk($table, 'checklist_template_id', 'checklist_templates', 'fk_ctli_template');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_template_items');
    }
};
