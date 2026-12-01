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
        Schema::create('warehouses', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->string('warehouse_type', 20)->default('BRANCH');
            $table->text('address')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $this->timestamps6($table);
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_wh_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_wh_code');
            $table->index(['tenant_id', 'branch_id', 'is_active'], 'idx_wh_branch');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_wh_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warehouses');
    }
};
