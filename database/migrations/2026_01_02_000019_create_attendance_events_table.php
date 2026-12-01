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
        Schema::create('attendance_events', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->char('event_uuid', 36)->charset('ascii')->collation('ascii_bin');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('shift_assignment_id')->nullable();
            $table->unsignedBigInteger('device_id')->nullable();
            $table->unsignedBigInteger('sync_operation_id')->nullable();
            $this->state($table, 'event_type');
            $table->string('source', 20);
            $table->dateTime('client_occurred_at', 6)->nullable();
            $table->string('client_timezone', 64)->nullable();
            $table->smallInteger('client_utc_offset_minutes')->nullable();
            $table->integer('device_clock_offset_seconds')->nullable();
            $table->dateTime('server_received_at', 6);
            $table->dateTime('normalized_occurred_at', 6)->nullable();
            $this->coordinates($table, 'latitude');
            $this->coordinates($table, 'longitude');
            $table->decimal('location_accuracy_meters', 8, 2)->nullable();
            $this->state($table, 'validation_status')->default('PENDING');
            $table->string('rejection_reason', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_ae_public_id');
            $table->unique(['tenant_id', 'event_uuid'], 'uq_ae_event_uuid');
            $table->index(['tenant_id', 'employee_id', 'server_received_at'], 'idx_ae_employee_received');
            $table->index(['tenant_id', 'employee_id', 'normalized_occurred_at'], 'idx_ae_employee_occurred');
            $table->index(['tenant_id', 'shift_assignment_id', 'event_type'], 'idx_ae_shift_type');
            $table->index(['tenant_id', 'validation_status'], 'idx_ae_validation');
            $table->index(['tenant_id', 'device_id'], 'idx_ae_device');
            $table->index(['tenant_id', 'sync_operation_id'], 'idx_ae_sync_op');

            // fk_ae_employee -> employees is added in the batch that creates employees.
            $this->tenantFk($table, 'shift_assignment_id', 'shift_assignments', 'fk_ae_shift');
            $this->tenantFk($table, 'device_id', 'devices', 'fk_ae_device');
            // fk_ae_sync_op -> sync_operations is added centrally: sync_operations is created later in this batch.
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_events');
    }
};
