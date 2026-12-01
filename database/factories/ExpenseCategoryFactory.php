<?php

namespace Database\Factories;

use App\Models\ExpenseCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ExpenseCategory>
 */
class ExpenseCategoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'EXP-'.fake()->unique()->numerify('###'),
            'name' => fake()->randomElement(['مواصلات', 'مستلزمات', 'رواتب', 'صيانة', 'إيجار', 'أخرى']),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the category can no longer be used.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
