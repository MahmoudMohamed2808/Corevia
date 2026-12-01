<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\EmployeeCertification;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EmployeeCertification>
 */
class EmployeeCertificationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $issuedAt = fake()->dateTimeBetween('-4 years', '-6 months');

        return [
            'employee_id' => Employee::factory(),
            'certification_name' => fake()->randomElement([
                'Certified HVAC Technician',
                'Electrical Safety Certificate',
                'Gas Fitting License',
                'Refrigeration Handling Certificate',
            ]),
            'issuing_authority' => fake()->company(),
            'certificate_number' => 'CERT-'.fake()->unique()->numerify('#####'),
            'issued_at' => $issuedAt->format('Y-m-d'),
            'expires_at' => fake()->dateTimeBetween('+6 months', '+4 years')->format('Y-m-d'),
            'verification_status' => 'PENDING',
            'notes' => fake()->optional()->sentence(),
            'created_by_membership_id' => null,
            'created_at' => now(),
        ];
    }

    public function verified(): static
    {
        return $this->state(fn (array $attributes): array => [
            'verification_status' => 'VERIFIED',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'issued_at' => fake()->dateTimeBetween('-6 years', '-4 years')->format('Y-m-d'),
            'expires_at' => fake()->dateTimeBetween('-3 years', '-1 year')->format('Y-m-d'),
            'verification_status' => 'EXPIRED',
        ]);
    }
}
