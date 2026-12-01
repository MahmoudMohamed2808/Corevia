<?php

namespace Database\Factories;

use App\Models\TaxRate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TaxRate>
 */
class TaxRateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'VAT-'.fake()->unique()->numerify('##'),
            'name' => 'ضريبة القيمة المضافة',
            'tax_type' => 'VAT',
            'rate_percent' => 14,
            'is_inclusive' => false,
            'is_default' => false,
            'is_active' => true,
            'effective_from' => null,
            'effective_until' => null,
        ];
    }

    /**
     * Indicate that the tax amount is already included in prices.
     */
    public function inclusive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_inclusive' => true,
        ]);
    }

    /**
     * Indicate that this is the tenant's default tax rate.
     */
    public function defaultRate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
        ]);
    }

    /**
     * Indicate that the rate is no longer active.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
