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
        Schema::create('specialties', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('code', 60);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 60);

            $table->unique(['tenant_id', 'public_id'], 'uq_specialties_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_specialties_code');
            $table->index(['tenant_id', 'is_active'], 'idx_specialties_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('specialties');
    }
};
