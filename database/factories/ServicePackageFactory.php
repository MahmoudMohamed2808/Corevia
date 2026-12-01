<?php

namespace Database\Factories;

use App\Models\ServicePackage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServicePackage>
 */
class ServicePackageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'PKG-'.fake()->unique()->numerify('###'),
            'name' => 'باقة '.fake()->randomElement(['الصيانة الشهرية', 'الصيانة السنوية', 'الفحص الشامل']),
            'description' => fake()->optional()->sentence(),
            'package_price' => fake()->numberBetween(1000, 20000),
            'tax_rate_id' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the package is no longer offered.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
