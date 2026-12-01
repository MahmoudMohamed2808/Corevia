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
        Schema::create('saved_reports', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->string('name', 150);
            $table->string('report_key', 100);
            $table->json('filters')->nullable();
            $table->boolean('is_shared')->default(false);
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_srep_public_id');
            $table->index(['tenant_id', 'created_by_membership_id'], 'idx_srep_owner');

            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_srep_owner');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_reports');
    }
};
