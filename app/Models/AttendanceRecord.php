<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\ValidationStatus;
use App\Models\Concerns\Auditable;
use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use App\Models\Concerns\HasStateMachine;
use Database\Factories\AttendanceRecordFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    /** @use HasFactory<AttendanceRecordFactory> */
    use Auditable, BelongsToTenant, HasFactory, HasPublicId, HasStateMachine;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'attendance_date' => 'date',
            'attendance_status' => AttendanceStatus::class,
            'first_check_in_at' => 'datetime',
            'last_check_out_at' => 'datetime',
            'validation_status' => ValidationStatus::class,
            'policy_snapshot' => 'array',
            'calculated_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * The review workflow is the state machine here; attendance_status is a
     * derived summary calculated from the employee's attendance events.
     */
    protected function stateField(): string
    {
        return 'validation_status';
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /** @return BelongsTo<ShiftAssignment, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(ShiftAssignment::class, 'shift_assignment_id');
    }

    /**
     * Events are linked by the shift because attendance_events deliberately
     * has no attendance_record_id (it would create a circular dependency).
     *
     * @return HasMany<AttendanceEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class, 'shift_assignment_id', 'shift_assignment_id');
    }

    /** @return HasMany<AttendanceException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(AttendanceException::class, 'attendance_record_id');
    }

    /** @return HasMany<AttendanceAdjustment, $this> */
    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class, 'attendance_record_id');
    }

    /** @return BelongsTo<AttendancePolicy, $this> */
    public function policy(): BelongsTo
    {
        return $this->belongsTo(AttendancePolicy::class, 'applied_attendance_policy_id');
    }
}
