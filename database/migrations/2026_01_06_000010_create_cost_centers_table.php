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
        Schema::create('cost_centers', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_cc_public_id');
            $table->unique(['tenant_id', 'code'], 'uq_cc_code');
            $table->index(['tenant_id', 'branch_id'], 'idx_cc_branch');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_cc_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_centers');
    }
};
