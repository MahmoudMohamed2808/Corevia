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
        Schema::create('service_area_branches', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('service_area_id');
            $table->unsignedBigInteger('branch_id');
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'service_area_id', 'branch_id'], 'uq_sab');
            $table->index(['tenant_id', 'branch_id'], 'idx_sab_branch');

            $this->tenantFk($table, 'service_area_id', 'service_areas', 'fk_sab_area');
            $this->tenantFk($table, 'branch_id', 'branches', 'fk_sab_branch');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_area_branches');
    }
};
