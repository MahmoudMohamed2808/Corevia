<?php

namespace App\Models;

use App\Enums\ProficiencyLevel;
use App\Models\Concerns\BelongsToTenant;
use Database\Factories\EmployeeSpecialtyFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeSpecialty extends Model
{
    /** @use HasFactory<EmployeeSpecialtyFactory> */
    use BelongsToTenant, HasFactory;

    /** @var array<int, string> */
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'proficiency_level' => ProficiencyLevel::class,
            'is_primary' => 'bool',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    /** @return BelongsTo<Specialty, $this> */
    public function specialty(): BelongsTo
    {
        return $this->belongsTo(Specialty::class, 'specialty_id');
    }
}
