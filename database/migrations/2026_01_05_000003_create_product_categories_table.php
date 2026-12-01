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
        Schema::create('product_categories', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_pc_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_pc_code');
            $table->index(['tenant_id', 'parent_id'], 'idx_pc_parent');

            $this->tenantFk($table, 'parent_id', 'product_categories', 'fk_pc_parent');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_categories');
    }
};
