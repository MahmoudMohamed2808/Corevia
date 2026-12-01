<?php

namespace Database\Factories;

use App\Enums\ProficiencyLevel;
use App\Models\Employee;
use App\Models\EmployeeSpecialty;
use App\Models\Specialty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeSpecialty>
 */
class EmployeeSpecialtyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'specialty_id' => Specialty::factory(),
            'proficiency_level' => ProficiencyLevel::Advanced,
            'is_primary' => false,
            'created_at' => now(),
        ];
    }

    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_primary' => true,
        ]);
    }
}
