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
        Schema::create('supplier_contacts', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('supplier_id');
            $table->string('name', 150);
            $table->string('job_title', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->boolean('is_primary')->default(false);
            $this->timestamps6($table);

            $table->index(['tenant_id', 'supplier_id'], 'idx_suc_supplier');

            $this->tenantFk($table, 'supplier_id', 'suppliers', 'fk_suc_supplier');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_contacts');
    }
};
