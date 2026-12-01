<?php

namespace Database\Factories;

use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ServiceCategory>
 */
class ServiceCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => 'CAT-'.fake()->unique()->numerify('###'),
            'name' => fake()->randomElement(['الصيانة', 'الإصلاح', 'التركيب', 'الفحص']),
            'description' => fake()->optional()->sentence(),
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the category is nested under a parent category.
     */
    public function child(): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => ServiceCategory::factory(),
        ]);
    }

    /**
     * Indicate that the category is no longer active.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
