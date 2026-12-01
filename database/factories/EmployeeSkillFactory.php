<?php

namespace Database\Factories;

use App\Enums\ProficiencyLevel;
use App\Models\Employee;
use App\Models\EmployeeSkill;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeSkill>
 */
class EmployeeSkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'skill_id' => Skill::factory(),
            'proficiency_level' => ProficiencyLevel::Intermediate,
            'experience_months' => fake()->numberBetween(1, 96),
            'is_verified' => false,
            'verified_by_employee_id' => null,
            'verified_at' => null,
            'valid_until' => null,
            'notes' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_verified' => true,
            'verified_by_employee_id' => Employee::factory(),
            'verified_at' => now(),
        ]);
    }

    public function expert(): static
    {
        return $this->state(fn (array $attributes): array => [
            'proficiency_level' => ProficiencyLevel::Expert,
        ]);
    }

    public function expiringSoon(): static
    {
        return $this->state(fn (array $attributes): array => [
            'valid_until' => now()->addMonths(2)->format('Y-m-d'),
        ]);
    }
}
