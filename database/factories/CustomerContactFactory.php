<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerContact>
 */
class CustomerContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'name' => fake()->name(),
            'job_title' => fake()->optional()->jobTitle(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'is_primary' => false,
            'receives_notifications' => true,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that this is the customer's primary contact.
     */
    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_primary' => true,
        ]);
    }

    /**
     * Indicate that the contact should not receive notifications.
     */
    public function silent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'receives_notifications' => false,
        ]);
    }
}
