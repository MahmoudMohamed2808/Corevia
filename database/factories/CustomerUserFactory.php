<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerUser>
 */
class CustomerUserFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'user_id' => User::factory(),
            'status' => 'INVITED',
            'can_see_billing' => true,
            'can_create_bookings' => true,
            'can_view_assets' => true,
            'invited_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'activated_at' => null,
            'last_login_at' => null,
        ];
    }

    /**
     * Indicate that the portal user has activated their account.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ACTIVE',
            'activated_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'last_login_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the portal user has been suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'SUSPENDED',
        ]);
    }

    /**
     * Indicate that portal access has been revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'REVOKED',
        ]);
    }
}
