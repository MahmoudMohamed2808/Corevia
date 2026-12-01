<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\Currency;
use App\Models\Plan;
use App\Models\PlanPrice;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlanPrice>
 */
class PlanPriceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'currency_id' => Currency::factory(),
            'country_id' => null,
            'billing_period' => 'MONTHLY',
            'amount' => fake()->randomFloat(4, 49, 999),
            'effective_from' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'effective_until' => null,
            'is_active' => true,
        ];
    }

    /**
     * Price the plan per quarter.
     */
    public function quarterly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_period' => 'QUARTERLY',
        ]);
    }

    /**
     * Price the plan per year.
     */
    public function yearly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_period' => 'YEARLY',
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
