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
        Schema::create('service_categories', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_scat_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_scat_code');
            $table->index(['tenant_id', 'parent_id'], 'idx_scat_parent');
            $table->index(['tenant_id', 'is_active', 'sort_order'], 'idx_scat_active');

            $this->tenantFk($table, 'parent_id', 'service_categories', 'fk_scat_parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_categories');
    }
};
