<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Tenant>
 */
class TenantFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'ten-'.fake()->unique()->slug(2),
            'name' => 'شركة '.fake()->company(),
            'legal_name' => fake()->company(),
            'tax_registration_number' => fake()->numerify('###-###-###'),
            'country_id' => Country::factory(),
            'status' => 'ACTIVE',
            'trial_ends_at' => null,
            'activated_at' => fake()->dateTimeBetween('-2 years', '-1 month'),
            'suspended_at' => null,
        ];
    }

    /**
     * Explicitly mark the tenant as fully activated.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ACTIVE',
            'activated_at' => fake()->dateTimeBetween('-2 years', '-1 month'),
            'trial_ends_at' => null,
            'suspended_at' => null,
        ]);
    }

    /**
     * Mark the tenant as being inside its trial window.
     */
    public function trial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'TRIAL',
            'activated_at' => null,
            'trial_ends_at' => fake()->dateTimeBetween('now', '+1 month'),
            'suspended_at' => null,
        ]);
    }

    /**
     * Mark the tenant as suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'SUSPENDED',
            'suspended_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    /**
     * Mark the tenant as archived (soft-deleted rows are handled by SoftDeletes).
     */
    public function archived(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ARCHIVED',
        ]);
    }
}
