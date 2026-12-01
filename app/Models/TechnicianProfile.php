<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\TechnicianProfileFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class TechnicianProfile extends Model
{
    /** @use HasFactory<TechnicianProfileFactory> */
    use BelongsToTenant, HasFactory, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'availability_status' => AvailabilityStatus::class,
            'can_receive_assignments' => 'bool',
            'max_open_jobs' => 'int',
            'service_radius_km' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /**
     * Assignments are stored against the employee, not the technician profile.
     *
     * @return HasManyThrough<WorkOrderAssignment, Employee, $this>
     */
    public function workOrderAssignments(): HasManyThrough
    {
        return $this->hasManyThrough(
            WorkOrderAssignment::class,
            Employee::class,
            'id',
            'employee_id',
            'employee_id',
            'id',
        );
    }

    /** @return HasManyThrough<Visit, Employee, $this> */
    public function visits(): HasManyThrough
    {
        return $this->hasManyThrough(
            Visit::class,
            Employee::class,
            'id',
            'employee_id',
            'employee_id',
            'id',
        );
    }
}
