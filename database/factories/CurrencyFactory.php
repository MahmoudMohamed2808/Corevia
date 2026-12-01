<?php

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Currency>
 */
class CurrencyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->currencyCode(),
            'name' => fake()->randomElement(['جنيه', 'ريال', 'درهم', 'دولار', 'يورو']),
            'symbol' => fake()->randomElement(['£', '﷼', 'د.إ', '$', '€']),
            'decimal_places' => 2,
            'is_active' => true,
        ];
    }
}
