<?php

namespace Database\Factories;

use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Feature>
 */
class FeatureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'module' => fake()->randomElement(['core', 'staff', 'booking', 'workorder', 'inventory', 'finance']),
            'name' => fake()->randomElement(['عدد المستخدمين', 'عدد الفروع', 'إشعارات SMS', 'مساحة التخزين']),
            'description' => fake()->sentence(),
            'value_type' => 'LIMIT',
            'unit' => fake()->randomElement(['users', 'branches', 'storage_mb', 'sms']),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the feature is a simple on/off flag.
     */
    public function boolean(): static
    {
        return $this->state(fn (array $attributes): array => [
            'value_type' => 'BOOLEAN',
            'unit' => null,
        ]);
    }

    /**
     * Indicate that the feature is metered by usage.
     */
    public function metered(): static
    {
        return $this->state(fn (array $attributes): array => [
            'value_type' => 'METERED',
        ]);
    }
}
