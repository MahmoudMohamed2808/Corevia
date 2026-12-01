<?php

namespace Database\Factories;

use App\Enums\CustomerKind;
use App\Models\Customer;
use App\Models\CustomerType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'شركة '.fake()->company();

        return [
            'customer_type_id' => CustomerType::factory(),
            'kind' => CustomerKind::Company,
            'name' => $name,
            'legal_name' => $name,
            'tax_registration_number' => fake()->numerify('###-###-###'),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'national_id' => null,
            'credit_limit' => fake()->numberBetween(1000, 100000),
            'payment_terms_days' => 30,
            'default_branch_id' => null,
            'status' => 'ACTIVE',
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the customer is an individual rather than a company.
     */
    public function individual(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => CustomerKind::Individual,
            'name' => fake()->name(),
            'legal_name' => null,
            'national_id' => fake()->numerify('##########'),
        ]);
    }

    /**
     * Indicate that the customer is a government or public entity.
     */
    public function entity(): static
    {
        return $this->state(fn (array $attributes): array => [
            'kind' => CustomerKind::Entity,
        ]);
    }

    /**
     * Indicate that the customer is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'INACTIVE',
        ]);
    }

    /**
     * Indicate that the customer is blocked from new business.
     */
    public function blocked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'BLOCKED',
        ]);
    }
}
