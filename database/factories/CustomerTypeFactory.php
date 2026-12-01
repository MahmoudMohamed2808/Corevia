<?php

namespace Database\Factories;

use App\Models\CustomerType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerType>
 */
class CustomerTypeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'CT-'.fake()->unique()->numerify('###'),
            'name' => fake()->randomElement(['أفراد', 'شركات', 'جهات حكومية', 'متعاقدون']),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the customer type cannot be used for new customers.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
