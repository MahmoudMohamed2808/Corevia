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
        Schema::create('customer_contacts', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_id');
            $table->string('name', 150);
            $table->string('job_title', 120)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email', 190)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->boolean('receives_notifications')->default(true);
            $table->string('notes', 255)->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();
            $this->softDeletes6($table);

            $table->index(['tenant_id', 'customer_id'], 'idx_cc_customer');
            $table->index(['tenant_id', 'phone'], 'idx_cc_phone');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cc_customer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_contacts');
    }
};
