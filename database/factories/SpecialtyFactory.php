<?php

namespace Database\Factories;

use App\Models\Specialty;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Specialty>
 */
class SpecialtyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SPEC-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement([
                'Air Conditioning Specialist',
                'High-Voltage Technician',
                'Gas Fitting',
                'Industrial Refrigeration',
                'Smart Home Systems',
            ]),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
            'created_at' => now(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
