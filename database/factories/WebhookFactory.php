<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Webhook>
 */
class WebhookFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'url' => fake()->url(),
            'events' => ['invoice.issued', 'payment.recorded'],
            'secret' => Str::random(32),
            'is_active' => true,
            'last_triggered_at' => null,
            'failure_count' => 0,
        ];
    }

    /**
     * Indicate that the webhook is disabled.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
