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
        Schema::create('eta_submissions', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_invoice_id');
            $table->string('document_type', 20);
            $table->unsignedSmallInteger('attempt_number')->default(1);
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $this->state($table);
            $table->char('eta_uuid', 36)->charset('ascii')->collation('ascii_bin')->nullable();
            $table->string('eta_reference', 100)->nullable();
            $table->string('error_code', 100)->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('submitted_at', 6);
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'customer_invoice_id'], 'idx_eta_invoice');
            $table->index(['tenant_id', 'status', 'submitted_at'], 'idx_eta_status');

            $this->tenantFk($table, 'customer_invoice_id', 'customer_invoices', 'fk_eta_invoice');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eta_submissions');
    }
};
