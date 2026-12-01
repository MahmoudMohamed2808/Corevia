<?php

namespace App\Models;

use App\Enums\AdjustmentStatus;
use App\Enums\AttendanceEventType;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\AttendanceAdjustmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceAdjustment extends Model
{
    /** @use HasFactory<AttendanceAdjustmentFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proposed_event_type' => AttendanceEventType::class,
            'proposed_occurred_at' => 'datetime',
            'original_snapshot' => 'array',
            'status' => AdjustmentStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<AttendanceRecord, $this> */
    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    /** @return BelongsTo<AttendanceEvent, $this> */
    public function targetEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'target_event_id');
    }

    /** @return BelongsTo<TenantMembership, $this> */
    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(TenantMembership::class, 'requested_by_membership_id');
    }

    /** @return BelongsTo<TenantMembership, $this> */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(TenantMembership::class, 'reviewed_by_membership_id');
    }

    /** @return BelongsTo<AttendanceEvent, $this> */
    public function resultingEvent(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'resulting_event_id');
    }
}
