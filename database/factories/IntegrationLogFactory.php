<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IntegrationLog>
 */
class IntegrationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'integration' => fake()->randomElement(['eta', 'payment_gateway', 'sms_provider']),
            'direction' => 'OUTBOUND',
            'operation' => 'submit_invoice',
            'related_type' => null,
            'related_public_id' => null,
            'request_payload' => ['invoice_number' => 'INV-'.fake()->numerify('######')],
            'response_payload' => ['accepted' => true],
            'http_status' => 200,
            'duration_ms' => fake()->numberBetween(10, 2000),
            'status' => 'SUCCESS',
            'error_message' => null,
        ];
    }

    /**
     * Indicate that the integration call failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'FAILED',
            'http_status' => 500,
            'error_message' => fake()->sentence(),
        ]);
    }

    /**
     * Indicate that the call was received from an external system.
     */
    public function inbound(): static
    {
        return $this->state(fn (array $attributes): array => [
            'direction' => 'INBOUND',
        ]);
    }
}
