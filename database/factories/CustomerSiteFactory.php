<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerSite;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerSite>
 */
class CustomerSiteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'branch_id' => null,
            'name' => 'موقع '.fake()->city(),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->phoneNumber(),
            'country_id' => null,
            'city' => fake()->city(),
            'area' => fake()->randomElement(['وسط المدينة', 'الحي الصناعي', 'المنطقة التجارية']),
            'address' => fake()->address(),
            'building' => fake()->optional()->numerify('مبنى ##'),
            'floor' => fake()->optional()->numerify('طابق #'),
            'apartment' => fake()->optional()->numerify('شقة ##'),
            'latitude' => fake()->latitude(20, 32),
            'longitude' => fake()->longitude(25, 36),
            'access_notes' => fake()->optional()->sentence(),
            'is_primary' => false,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that this is the customer's primary service site.
     */
    public function primary(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_primary' => true,
        ]);
    }

    /**
     * Indicate that the site is no longer in service.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
