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
        Schema::create('shift_templates', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('code', 50);
            $table->string('name', 120);
            $table->time('start_time');
            $table->time('end_time');
            $table->boolean('crosses_midnight')->default(false);
            $table->unsignedSmallInteger('planned_break_minutes')->default(0);
            $table->boolean('is_active')->default(true);
            $table->string('description', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'code', 50);

            $table->unique(['tenant_id', 'public_id'], 'uq_st_public_id');
            $table->unique(['tenant_id', 'code_active'], 'uq_st_code');
            $table->index(['tenant_id', 'branch_id', 'is_active'], 'idx_st_branch');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_st_branch');
        });

        $this->addCheck(
            'shift_templates',
            'chk_st_crosses',
            'crosses_midnight = 1 or end_time > start_time',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('shift_templates');
    }
};
