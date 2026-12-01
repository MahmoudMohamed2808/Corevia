<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Branch>
 */
class BranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'BR-'.fake()->unique()->numerify('###'),
            'name' => 'فرع '.fake()->city(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'country_id' => Country::factory(),
            'city' => fake()->city(),
            'address' => fake()->address(),
            'latitude' => fake()->latitude(-37, 37),
            'longitude' => fake()->longitude(-25, 60),
            'is_main' => false,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that this is the tenant's main branch.
     */
    public function main(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_main' => true,
        ]);
    }

    /**
     * Indicate that the branch is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
