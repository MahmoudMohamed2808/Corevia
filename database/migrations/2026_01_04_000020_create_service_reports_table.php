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
        Schema::create('service_reports', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('work_order_id');
            $table->string('report_number', 50);
            $table->string('status', 20)->default('DRAFT');
            $table->json('snapshot')->nullable();
            $table->unsignedBigInteger('pdf_attachment_id')->nullable();
            $table->dateTime('issued_at', 6)->nullable();
            $table->unsignedBigInteger('created_by_membership_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_sr_public_id');
            $table->unique(['tenant_id', 'report_number'], 'uq_sr_number');
            $table->index(['tenant_id', 'work_order_id'], 'idx_sr_wo');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_sr_wo');
            $this->tenantFk($table, 'created_by_membership_id', 'tenant_memberships', 'fk_sr_created_by');
            // pdf_attachment_id FK is deferred to Part 14 (fk_sr_pdf).
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_reports');
    }
};
