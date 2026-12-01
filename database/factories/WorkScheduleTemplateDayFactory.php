<?php

namespace Database\Factories;

use App\Models\ShiftTemplate;
use App\Models\WorkScheduleTemplate;
use App\Models\WorkScheduleTemplateDay;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkScheduleTemplateDay>
 */
class WorkScheduleTemplateDayFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_schedule_template_id' => WorkScheduleTemplate::factory(),
            'day_of_week' => fake()->numberBetween(1, 7),
            'shift_template_id' => ShiftTemplate::factory(),
            'sequence_number' => 1,
            'is_working_day' => true,
            'created_at' => now(),
        ];
    }

    public function weekend(): static
    {
        return $this->state(fn (array $attributes): array => [
            'day_of_week' => fake()->randomElement([6, 7]),
        ]);
    }

    public function nonWorking(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_working_day' => false,
        ]);
    }
}
