<?php

namespace App\Models;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\AttendanceExceptionFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceException extends Model
{
    /** @use HasFactory<AttendanceExceptionFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'severity' => ExceptionSeverity::class,
            'evidence' => 'array',
            'status' => ExceptionStatus::class,
            'resolved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /** @return BelongsTo<AttendanceRecord, $this> */
    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    /** @return BelongsTo<AttendanceEvent, $this> */
    public function event(): BelongsTo
    {
        return $this->belongsTo(AttendanceEvent::class, 'attendance_event_id');
    }

    /** @return BelongsTo<ShiftAssignment, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'shift_assignment_id');
    }

    /** @return BelongsTo<TenantMembership, $this> */
    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(TenantMembership::class, 'resolved_by_membership_id');
    }
}
