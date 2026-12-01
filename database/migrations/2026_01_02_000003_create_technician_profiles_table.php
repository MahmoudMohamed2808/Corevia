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
        Schema::create('technician_profiles', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('employee_id');
            $table->string('technician_code', 40);
            $table->boolean('can_receive_assignments')->default(true);
            $this->state($table, 'availability_status')->default('AVAILABLE');
            $table->unsignedSmallInteger('max_open_jobs')->default(5);
            $table->decimal('service_radius_km', 8, 2)->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);
            $this->activeCode($table, 'technician_code', 40);

            $table->unique(['tenant_id', 'employee_id'], 'uq_tp_employee');
            $table->unique(['tenant_id', 'technician_code_active'], 'uq_tp_code');
            $table->index(['tenant_id', 'availability_status', 'can_receive_assignments'], 'idx_tp_availability');

            // fk_tp_employee -> employees is added in the batch that creates employees.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_profiles');
    }
};
