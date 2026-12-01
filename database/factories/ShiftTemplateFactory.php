<?php

namespace Database\Factories;

use App\Models\ShiftTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ShiftTemplate>
 */
class ShiftTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'branch_id' => null,
            'code' => 'SHIFT-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['Morning Shift', 'Afternoon Shift', 'Evening Shift', 'Night Shift']),
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'crosses_midnight' => false,
            'planned_break_minutes' => 30,
            'is_active' => true,
            'description' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }

    public function night(): static
    {
        return $this->state(fn (array $attributes): array => [
            'name' => 'Night Shift',
            'start_time' => '22:00:00',
            'end_time' => '06:00:00',
            'crosses_midnight' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
