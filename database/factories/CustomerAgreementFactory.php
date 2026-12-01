<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\CustomerAgreement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerAgreement>
 */
class CustomerAgreementFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'branch_id' => null,
            'agreement_number' => 'AGR-'.fake()->unique()->numerify('#####'),
            'title' => 'عقد صيانة '.fake()->year(),
            'starts_on' => fake()->dateTimeBetween('-1 year', 'now')?->format('Y-m-d'),
            'ends_on' => fake()->optional()->dateTimeBetween('now', '+2 years')?->format('Y-m-d'),
            'status' => 'DRAFT',
            'sla_response_hours' => 24,
            'sla_resolution_hours' => 48,
            'discount_percent' => fake()->numberBetween(0, 20),
            'payment_terms_days' => 30,
            'auto_renew' => false,
            'signed_at' => null,
            'notes' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Indicate that the agreement is active and signed.
     */
    public function active(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ACTIVE',
            'signed_at' => fake()->dateTimeBetween('-1 year', 'now'),
        ]);
    }

    /**
     * Indicate that the agreement has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'EXPIRED',
            'ends_on' => fake()->dateTimeBetween('-1 year', '-1 day')?->format('Y-m-d'),
        ]);
    }

    /**
     * Indicate that the agreement was terminated early.
     */
    public function terminated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'TERMINATED',
        ]);
    }

    /**
     * Indicate that the agreement renews automatically.
     */
    public function autoRenew(): static
    {
        return $this->state(fn (array $attributes): array => [
            'auto_renew' => true,
        ]);
    }
}
