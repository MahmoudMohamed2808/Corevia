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
        Schema::create('booking_status_history', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('booking_id');
            $this->state($table, 'from_status')->nullable();
            $this->state($table, 'to_status');
            $table->string('reason', 255)->nullable();
            $table->unsignedBigInteger('changed_by_membership_id')->nullable();
            $table->unsignedBigInteger('changed_by_user_id')->nullable();
            $table->dateTime('created_at', 6);

            $table->index(['tenant_id', 'booking_id', 'created_at'], 'idx_bsh_booking');
            $table->index(['tenant_id', 'to_status'], 'idx_bsh_to_status');

            $this->tenantFk($table, 'booking_id', 'bookings', 'fk_bsh_booking');
            $this->tenantFk($table, 'changed_by_membership_id', 'tenant_memberships', 'fk_bsh_membership');
            $this->globalFk($table, 'changed_by_user_id', 'users', 'fk_bsh_user');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_status_history');
    }
};
