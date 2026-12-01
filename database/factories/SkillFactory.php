<?php

namespace Database\Factories;

use App\Models\GlobalSkill;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Skill>
 */
class SkillFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'global_skill_id' => null,
            'code' => 'SKILL-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement([
                'HVAC Installation',
                'Electrical Wiring',
                'Plumbing Repair',
                'Refrigeration',
                'Solar Panels',
                'Appliance Diagnostics',
            ]),
            'category' => fake()->randomElement(['HVAC', 'Electrical', 'Plumbing', 'Mechanical']),
            'description' => fake()->optional()->sentence(),
            'requires_certification' => false,
            'is_active' => true,
            'created_at' => now(),
        ];
    }

    public function certifiedOnly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'requires_certification' => true,
        ]);
    }

    public function fromGlobalSkill(GlobalSkill|Factory|null $globalSkill = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'global_skill_id' => $globalSkill ?? GlobalSkill::factory(),
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
