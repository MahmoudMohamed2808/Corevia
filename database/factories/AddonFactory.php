<?php

namespace Database\Factories;

use App\Models\Addon;
use App\Models\Feature;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Addon>
 */
class AddonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->randomElement(['مستخدمون إضافيون', 'رسائل SMS إضافية', 'مساحة تخزين إضافية']),
            'description' => fake()->sentence(),
            'feature_id' => Feature::factory(),
            'is_active' => true,
        ];
    }
}
