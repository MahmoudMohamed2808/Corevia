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
        Schema::create('employee_skills', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('skill_id');
            $this->state($table, 'proficiency_level');
            $table->unsignedSmallInteger('experience_months')->nullable();
            $table->boolean('is_verified')->default(false);
            $table->unsignedBigInteger('verified_by_employee_id')->nullable();
            $table->dateTime('verified_at', 6)->nullable();
            $table->date('valid_until')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'employee_id', 'skill_id'], 'uq_employee_skills');
            $table->index(['tenant_id', 'skill_id'], 'idx_es_skill');
            $table->index(['tenant_id', 'proficiency_level'], 'idx_es_level');
            $table->index(['tenant_id', 'is_verified'], 'idx_es_verified');
            $table->index(['tenant_id', 'verified_by_employee_id'], 'idx_es_verified_by');

            // fk_es_employee and fk_es_verified_by -> employees are added in the batch that creates employees.
            $this->tenantFk($table, 'skill_id', 'skills', 'fk_es_skill');
        });

        $this->addCheck(
            'employee_skills',
            'chk_es_verified',
            '(is_verified = 0 and verified_at is null) or (is_verified = 1 and verified_at is not null and verified_by_employee_id is not null)',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_skills');
    }
};
