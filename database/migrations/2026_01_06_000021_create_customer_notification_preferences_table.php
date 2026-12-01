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
        Schema::create('customer_notification_preferences', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('customer_id');
            $table->boolean('allow_email')->default(true);
            $table->boolean('allow_sms')->default(true);
            $table->boolean('allow_whatsapp')->default(true);
            $table->boolean('booking_updates')->default(true);
            $table->boolean('invoice_reminders')->default(true);
            $table->boolean('marketing')->default(false);
            $table->dateTime('updated_at', 6)->nullable();
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'customer_id'], 'uq_cnp');

            $this->tenantFk($table, 'customer_id', 'customers', 'fk_cnp_customer');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_notification_preferences');
    }
};
