<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAddress>
 */
class CustomerAddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'address_type' => 'BILLING',
            'country_id' => null,
            'city' => fake()->city(),
            'area' => fake()->randomElement(['وسط المدينة', 'الحي التجاري']),
            'address' => fake()->address(),
            'postal_code' => fake()->optional()->numerify('#####'),
            'is_default' => false,
        ];
    }

    /**
     * Indicate that this is the shipping address.
     */
    public function shipping(): static
    {
        return $this->state(fn (array $attributes): array => [
            'address_type' => 'SHIPPING',
        ]);
    }

    /**
     * Indicate that this is the customer's default address.
     */
    public function default(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
        ]);
    }
}
