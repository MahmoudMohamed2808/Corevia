<?php

namespace Database\Factories;

use App\Models\Addon;
use App\Models\AddonPrice;
use App\Models\Country;
use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AddonPrice>
 */
class AddonPriceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'addon_id' => Addon::factory(),
            'currency_id' => Currency::factory(),
            'country_id' => null,
            'billing_period' => 'MONTHLY',
            'amount' => fake()->randomFloat(4, 5, 500),
            'effective_from' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'effective_until' => null,
            'is_active' => true,
        ];
    }

    /**
     * Charge for the add-on once instead of per month.
     */
    public function oneTime(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_period' => 'ONE_TIME',
        ]);
    }

    /**
     * Restrict the price to a specific country.
     */
    public function forCountry(): static
    {
        return $this->state(fn (array $attributes): array => [
            'country_id' => Country::factory(),
        ]);
    }
}
