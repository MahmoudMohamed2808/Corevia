<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use App\Models\Concerns\HasPublicId;
use Database\Factories\WorkScheduleTemplateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkScheduleTemplate extends Model
{
    /** @use HasFactory<WorkScheduleTemplateFactory> */
    use BelongsToTenant, HasFactory, HasPublicId, SoftDeletes;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'bool',
        ];
    }

    /** @return HasMany<WorkScheduleTemplateDay, $this> */
    public function days(): HasMany
    {
        return $this->hasMany(WorkScheduleTemplateDay::class, 'work_schedule_template_id');
    }

    /** @return HasMany<EmployeeWorkSchedule, $this> */
    public function employeeSchedules(): HasMany
    {
        return $this->hasMany(EmployeeWorkSchedule::class, 'work_schedule_template_id');
    }
}
