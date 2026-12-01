<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => fake()->unique()->slug(2),
            'name' => fake()->randomElement(['مدير الشركة', 'مشرف فروع', 'فني', 'محاسب', 'موظف استقبال']),
            'description' => fake()->sentence(),
            'is_system' => false,
            'is_active' => true,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Mark the role as a system-provided role that must not be edited.
     */
    public function system(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_system' => true,
        ]);
    }

    /**
     * Indicate that the role is disabled.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
