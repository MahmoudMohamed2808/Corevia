<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\AttendancePolicyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendancePolicy extends Model
{
    /** @use HasFactory<AttendancePolicyFactory> */
    use BelongsToTenant, HasFactory, HasPublicId, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'allow_offline_attendance' => 'bool',
            'require_location' => 'bool',
            'max_location_accuracy_meters' => 'decimal:2',
            'auto_close_missing_checkout' => 'bool',
            'is_active' => 'bool',
        ];
    }

    /** @return HasMany<AttendancePolicyAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(AttendancePolicyAssignment::class, 'attendance_policy_id');
    }

    /** @return HasMany<AttendanceRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class, 'applied_attendance_policy_id');
    }
}
