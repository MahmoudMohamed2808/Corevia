<?php

namespace Database\Factories;

use App\Models\Webhook;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WebhookDelivery>
 */
class WebhookDeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'webhook_id' => Webhook::factory(),
            'event_type' => 'invoice.issued',
            'payload' => ['invoice_id' => fake()->numberBetween(1, 10000)],
            'response_status' => 200,
            'response_body' => null,
            'status' => 'DELIVERED',
            'attempts' => 1,
            'next_retry_at' => null,
            'delivered_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }

    /**
     * Indicate that the delivery is waiting to be attempted.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'PENDING',
            'response_status' => null,
            'attempts' => 0,
            'delivered_at' => null,
        ]);
    }

    /**
     * Indicate that the delivery failed and will be retried.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'FAILED',
            'response_status' => 500,
            'attempts' => 2,
            'next_retry_at' => fake()->dateTimeBetween('now', '+1 hour'),
            'delivered_at' => null,
        ]);
    }
}
