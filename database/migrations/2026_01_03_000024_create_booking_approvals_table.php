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
        Schema::create('booking_approvals', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('booking_id');
            $table->string('decision', 20);
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('decided_by_membership_id');
            $table->dateTime('decided_at', 6);
            $table->dateTime('created_at', 6);

            $table->unique(['tenant_id', 'booking_id'], 'uq_ba_booking');
            $table->index(['tenant_id', 'decided_by_membership_id'], 'idx_ba_decider');

            $this->tenantFk($table, 'booking_id', 'bookings', 'fk_ba_booking');
            $this->tenantFk($table, 'decided_by_membership_id', 'tenant_memberships', 'fk_ba_decider');
        });

        $this->addCheck('booking_approvals', 'chk_ba_decision', "decision in ('APPROVED', 'REJECTED')");
        $this->addCheck('booking_approvals', 'chk_ba_reason', "decision = 'APPROVED' or reason is not null");
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_approvals');
    }
};
