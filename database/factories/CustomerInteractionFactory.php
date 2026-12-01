<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerInteraction;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerInteraction>
 */
class CustomerInteractionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'interaction_type' => 'CALL',
            'direction' => 'OUTBOUND',
            'subject' => fake()->optional()->sentence(),
            'body' => fake()->optional()->paragraph(),
            'occurred_at' => fake()->dateTimeBetween('-1 year', 'now'),
            'related_type' => null,
            'related_public_id' => null,
            'created_by_membership_id' => null,
        ];
    }

    /**
     * Indicate that the interaction was an incoming email.
     */
    public function email(): static
    {
        return $this->state(fn (array $attributes): array => [
            'interaction_type' => 'EMAIL',
            'direction' => 'INBOUND',
        ]);
    }

    /**
     * Indicate that the interaction happened over WhatsApp.
     */
    public function whatsapp(): static
    {
        return $this->state(fn (array $attributes): array => [
            'interaction_type' => 'WHATSAPP',
        ]);
    }

    /**
     * Indicate that the interaction was an on-site visit.
     */
    public function visit(): static
    {
        return $this->state(fn (array $attributes): array => [
            'interaction_type' => 'VISIT',
        ]);
    }
}
