<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\MembershipBranch;
use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MembershipBranch>
 */
class MembershipBranchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_membership_id' => TenantMembership::factory(),
            'branch_id' => Branch::factory(),
            'is_default' => false,
        ];
    }

    /**
     * Indicate that this is the member's default branch.
     */
    public function default(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
        ]);
    }
}
