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
        Schema::create('skills', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('global_skill_id')->nullable();
            $table->string('code', 60);
            $table->string('name', 150);
            $table->string('category', 100)->nullable();
            $table->text('description')->nullable();
            $table->boolean('requires_certification')->default(false);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 60);

            $table->unique(['tenant_id', 'public_id'], 'uq_skills_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_skills_code');
            $table->index('global_skill_id', 'idx_skills_global');
            $table->index(['tenant_id', 'category'], 'idx_skills_category');
            $table->index(['tenant_id', 'is_active'], 'idx_skills_active');

            $this->globalFk($table, 'global_skill_id', 'global_skills', 'fk_skills_global');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('skills');
    }
};
