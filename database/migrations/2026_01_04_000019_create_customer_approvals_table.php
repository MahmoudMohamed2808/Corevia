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
        Schema::create('customer_approvals', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('work_order_id');
            $table->string('approval_type', 30);
            $this->money($table, 'amount', true);
            $table->string('status', 20)->default('PENDING');
            $table->string('channel', 20)->default('ONSITE');
            $table->dateTime('requested_at', 6);
            $table->dateTime('responded_at', 6)->nullable();
            $table->string('approved_by_name', 150)->nullable();
            $table->unsignedBigInteger('signature_id')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_ca_public_id');
            $table->index(['tenant_id', 'work_order_id', 'status'], 'idx_ca_wo');

            $this->tenantFk($table, 'work_order_id', 'work_orders', 'fk_ca_wo');
            $this->tenantFk($table, 'signature_id', 'signatures', 'fk_ca_signature');
        });

        $this->addCheck('customer_approvals', 'chk_ca_rejected', "status <> 'REJECTED' or responded_at is not null");
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_approvals');
    }
};
