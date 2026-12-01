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
        Schema::create('global_skills', function (Blueprint $table): void {
            $table->id();
            $this->asciiColumn($table, 'code', 60);
            $table->string('name', 150);
            $table->string('category', 100)->nullable();
            $table->boolean('requires_certification')->default(false);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);

            $table->unique('code', 'uq_global_skills_code');
            $table->index(['category', 'is_active'], 'idx_global_skills_category');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('global_skills');
    }
};
