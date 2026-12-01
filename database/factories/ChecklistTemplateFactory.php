<?php

namespace Database\Factories;

use App\Models\ChecklistTemplate;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChecklistTemplate>
 */
class ChecklistTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'service_id' => Service::factory(),
            'code' => 'CLT-'.fake()->unique()->numerify('###'),
            'name' => 'قائمة فحص '.fake()->randomElement(['المكيفات', 'الكهرباء', 'السباكة']),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the template is generic and not tied to a service.
     */
    public function generic(): static
    {
        return $this->state(fn (array $attributes): array => [
            'service_id' => null,
        ]);
    }

    /**
     * Indicate that the template is no longer used.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
