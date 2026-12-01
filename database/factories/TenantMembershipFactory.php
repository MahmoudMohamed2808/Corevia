<?php

namespace Database\Factories;

use App\Models\TenantMembership;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantMembership>
 */
class TenantMembershipFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'membership_number' => null,
            'status' => 'ACTIVE',
            'joined_at' => fake()->dateTimeBetween('-2 years', 'now'),
            'invited_by_user_id' => null,
        ];
    }

    /**
     * Indicate that the invitation has not been accepted yet.
     */
    public function invited(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'INVITED',
            'joined_at' => null,
        ]);
    }

    /**
     * Indicate that the membership is suspended.
     */
    public function suspended(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'SUSPENDED',
        ]);
    }

    /**
     * Indicate that the member has left the company.
     */
    public function left(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'LEFT',
        ]);
    }
}
