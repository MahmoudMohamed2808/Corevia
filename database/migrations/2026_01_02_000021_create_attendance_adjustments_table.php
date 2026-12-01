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
        Schema::create('attendance_adjustments', function (Blueprint $table): void {
            $table->id();
            $this->tenantOwned($table);
            $this->ulidColumn($table);
            $table->unsignedBigInteger('attendance_record_id');
            $table->unsignedBigInteger('target_event_id')->nullable();
            $table->unsignedBigInteger('requested_by_membership_id');
            $this->state($table, 'proposed_event_type');
            $table->dateTime('proposed_occurred_at', 6);
            $table->json('original_snapshot')->nullable();
            $table->text('reason');
            $this->state($table, 'status')->default('PENDING');
            $table->unsignedBigInteger('reviewed_by_membership_id')->nullable();
            $table->dateTime('reviewed_at', 6)->nullable();
            $table->text('decision_note')->nullable();
            $table->unsignedBigInteger('resulting_event_id')->nullable();
            $table->dateTime('created_at', 6);
            $table->dateTime('updated_at', 6)->nullable();

            $table->unique(['tenant_id', 'public_id'], 'uq_aadj_public_id');
            $table->index(['tenant_id', 'attendance_record_id'], 'idx_aadj_record');
            $table->index(['tenant_id', 'status'], 'idx_aadj_status');
            $table->index(['tenant_id', 'requested_by_membership_id'], 'idx_aadj_requested_by');
            $table->index(['tenant_id', 'target_event_id'], 'idx_aadj_target');
            $table->index(['tenant_id', 'resulting_event_id'], 'idx_aadj_result');

            $this->tenantFk($table, 'attendance_record_id', 'attendance_records', 'fk_aadj_record');
            $this->tenantFk($table, 'target_event_id', 'attendance_events', 'fk_aadj_target');
            $this->tenantFk($table, 'requested_by_membership_id', 'tenant_memberships', 'fk_aadj_requested_by');
            $this->tenantFk($table, 'reviewed_by_membership_id', 'tenant_memberships', 'fk_aadj_reviewed_by');
            $this->tenantFk($table, 'resulting_event_id', 'attendance_events', 'fk_aadj_result');
        });

        $this->addCheck(
            'attendance_adjustments',
            'chk_aadj_self_review',
            'reviewed_by_membership_id is null or reviewed_by_membership_id <> requested_by_membership_id',
        );
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_adjustments');
    }
};
