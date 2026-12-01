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
        Schema::create('document_categories', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('applies_to', 30);
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('expires_after_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'code_active', 'applies_to'], 'uq_dcat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_categories');
    }
};
