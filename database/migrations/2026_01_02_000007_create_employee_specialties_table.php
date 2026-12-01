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
        Schema::create('employee_specialties', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('specialty_id');
            $this->state($table, 'proficiency_level');
            $table->boolean('is_primary')->default(false);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'employee_id', 'specialty_id'], 'uq_employee_specialties');
            $table->index(['tenant_id', 'specialty_id'], 'idx_esp_specialty');
            $table->index(['tenant_id', 'employee_id', 'is_primary'], 'idx_esp_primary');

            // fk_esp_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'specialty_id', 'specialties', 'fk_esp_specialty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_specialties');
    }
};
