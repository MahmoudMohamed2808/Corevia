<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\MembershipRoleAssignment;
use App\Models\Role;
use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipRoleAssignment>
 */
class MembershipRoleAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_membership_id' => TenantMembership::factory(),
            'role_id' => Role::factory(),
            'scope_type' => 'TENANT',
            'branch_id' => null,
            'assigned_by_membership_id' => null,
            'starts_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'expires_at' => null,
            'revoked_at' => null,
        ];
    }

    /**
     * Limit the assignment to a single branch.
     */
    public function branchScope(): static
    {
        return $this->state(fn (array $attributes): array => [
            'scope_type' => 'BRANCH',
            'branch_id' => Branch::factory(),
        ]);
    }

    /**
     * Indicate that the assignment has been revoked.
     */
    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'revoked_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
