<?php

namespace Database\Factories;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_code' => 'EMP-'.fake()->unique()->numberBetween(1000, 999999),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'display_name' => fake()->name(),
            'job_title' => fake()->jobTitle(),
            'employment_type' => EmploymentType::FullTime,
            'hire_date' => fake()->dateTimeBetween('-4 years', '-1 month')?->format('Y-m-d'),
            'status' => EmployeeStatus::Active,
            'created_at' => now(),
        ];
    }

    public function technician(): static
    {
        return $this->state(fn (array $attributes): array => [
            'job_title' => 'Technician',
        ]);
    }

    public function terminated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => EmployeeStatus::Terminated,
            'termination_date' => now()->subDay()->format('Y-m-d'),
        ]);
    }
}
