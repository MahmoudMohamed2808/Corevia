<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => null,
            'actor_user_id' => null,
            'actor_membership_id' => null,
            'action' => fake()->randomElement(['model.created', 'model.updated', 'model.deleted']),
            'module' => fake()->randomElement(['Tenant', 'Branch', 'Role', 'TenantMembership']),
            'subject_type' => Tenant::class,
            'subject_id' => fake()->numberBetween(1, 10000),
            'subject_public_id' => (string) Str::ulid(),
            'old_values' => null,
            'new_values' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'occurred_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }

    /**
     * Attribute the audit entry to a platform user.
     */
    public function withActor(): static
    {
        return $this->state(fn (array $attributes): array => [
            'actor_user_id' => User::factory(),
        ]);
    }

    /**
     * Record the before/after values of the change.
     *
     * @param  array<string, mixed>  $oldValues
     * @param  array<string, mixed>  $newValues
     */
    public function withChanges(array $oldValues, array $newValues): static
    {
        return $this->state(fn (array $attributes): array => [
            'old_values' => $oldValues,
            'new_values' => $newValues,
        ]);
    }
}
