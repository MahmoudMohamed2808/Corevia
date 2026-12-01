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
        Schema::create('employee_certifications', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('employee_id');
            $table->string('certification_name', 180);
            $table->string('issuing_authority', 180)->nullable();
            $table->string('certificate_number', 100)->nullable();
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $this->state($table, 'verification_status')->default('PENDING');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->index(['tenant_id', 'employee_id'], 'idx_ec_employee');
            $table->index(['tenant_id', 'expires_at'], 'idx_ec_expiry');
            $table->index(['tenant_id', 'verification_status'], 'idx_ec_status');

            // fk_ec_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_ec_created_by');
        });

        $this->addCheck(
            'employee_certifications',
            'chk_ec_dates',
            'expires_at is null or issued_at is null or expires_at >= issued_at',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_certifications');
    }
};
