<?php

namespace Database\Factories;

use App\Models\UnitOfMeasure;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitOfMeasure>
 */
class UnitOfMeasureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->lexify('???')),
            'name' => fake()->unique()->randomElement(['قطعة', 'كيلوغرام', 'متر', 'لتر', 'علبة', 'طقم']),
            'allows_decimals' => false,
            'is_active' => true,
        ];
    }

    /**
     * Allow fractional quantities for this unit.
     */
    public function decimal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'allows_decimals' => true,
        ]);
    }

    /**
     * Indicate that the unit is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
