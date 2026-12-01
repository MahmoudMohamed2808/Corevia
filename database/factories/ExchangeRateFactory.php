<?php

namespace Database\Factories;

use App\Models\Currency;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExchangeRate>
 */
class ExchangeRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'base_currency_id' => Currency::factory(),
            'quote_currency_id' => Currency::factory(),
            'rate' => fake()->randomFloat(10, 0.5, 50),
            'effective_date' => fake()->date('Y-m-d', 'now'),
            'source' => 'MANUAL',
        ];
    }
}
