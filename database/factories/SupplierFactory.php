<?php

namespace Database\Factories;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Supplier>
 */
class SupplierFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'SUP-'.fake()->unique()->numerify('###'),
            'name' => fake()->unique()->company(),
            'legal_name' => fake()->optional()->company(),
            'tax_registration_number' => fake()->optional()->numerify('##############'),
            'currency_id' => null,
            'payment_terms_days' => fake()->randomElement([0, 15, 30, 45, 60]),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->companyEmail(),
            'address' => fake()->optional()->address(),
            'status' => 'ACTIVE',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the supplier is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'INACTIVE',
        ]);
    }

    /**
     * Indicate that the supplier is blocked from new purchases.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'BLOCKED',
        ]);
    }
}
