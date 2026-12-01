<?php

namespace Database\Factories;

use App\Models\GlobalSkill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GlobalSkill>
 */
class GlobalSkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->randomElement([
                'إصلاح التكييف',
                'الصيانة الكهربائية',
                'صيانة المضخات',
                'تركيب الأجهزة',
                'اللحام',
            ]),
            'category' => fake()->randomElement(['HVAC', 'Electrical', 'Plumbing', 'Mechanical']),
            'requires_certification' => false,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that a valid certification is required for this skill.
     */
    public function certifiedOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_certification' => true,
        ]);
    }
}
