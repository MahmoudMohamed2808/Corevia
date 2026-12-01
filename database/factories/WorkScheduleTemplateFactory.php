<?php

namespace Database\Factories;

use App\Models\WorkScheduleTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkScheduleTemplate>
 */
class WorkScheduleTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'WST-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement([
                'Standard 5-Day Week',
                '6-Day Rotation',
                'Weekend Coverage',
                'Flexible Field Schedule',
            ]),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
            'created_at' => now(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
