<?php

namespace Database\Factories;

use App\Models\Country;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'iso2' => fake()->unique()->countryCode(),
            'iso3' => Str::upper(fake()->unique()->lexify('???')),
            'name' => fake()->country(),
            'phone_code' => '+'.fake()->numberBetween(1, 999),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the country should not be selectable in forms.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
