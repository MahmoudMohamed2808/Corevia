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
        Schema::create('booking_slots', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('service_id')->nullable();
            $table->unsignedBigInteger('service_scope_id')->storedAs('ifnull(service_id, 0)');
            $table->dateTime('slot_start_at', 6);
            $table->dateTime('slot_end_at', 6);
            $table->unsignedSmallInteger('capacity')->default(1);
            $table->unsignedSmallInteger('booked_count')->default(0);
            $table->boolean('is_active')->default(true);
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'branch_id', 'service_scope_id', 'slot_start_at'], 'uq_bslot');
            $table->index(['tenant_id', 'slot_start_at'], 'idx_bslot_start');

            $this->tenantFk($table, 'branch_id', 'branches', 'fk_bslot_branch');
            $this->tenantFk($table, 'service_id', 'services', 'fk_bslot_service');
        });

        $this->addCheck('booking_slots', 'chk_bslot_counts', 'booked_count <= capacity');
        $this->addCheck('booking_slots', 'chk_bslot_window', 'slot_end_at > slot_start_at');
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slots');
    }
};
