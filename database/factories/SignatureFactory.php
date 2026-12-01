<?php

namespace Database\Factories;

use App\Models\Signature;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Signature>
 */
class SignatureFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'signable_type' => 'work_order',
            'signable_public_id' => (string) Str::ulid(),
            'signer_name' => fake()->name(),
            'signer_role' => 'CUSTOMER',
            'signed_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'attachment_id' => null,
            'content_hash' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
        ];
    }

    public function forApproval(): static
    {
        return $this->state(fn (array $attributes): array => [
            'signable_type' => 'customer_approval',
        ]);
    }

    public function forVisit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'signable_type' => 'visit',
        ]);
    }
}
