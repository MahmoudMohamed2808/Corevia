<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApiClient>
 */
class ApiClientFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company(),
            'client_key' => (string) Str::uuid(),
            'abilities' => ['invoices:read', 'invoices:write'],
            'allowed_ips' => ['127.0.0.1'],
            'rate_limit_per_minute' => 60,
            'is_active' => true,
            'last_used_at' => null,
            'expires_at' => null,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the client credentials are disabled.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Do not restrict the client by source IP.
     */
    public function unrestrictedIps(): static
    {
        return $this->state(fn (array $attributes): array => [
            'allowed_ips' => null,
        ]);
    }
}
