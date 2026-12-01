<?php

namespace Database\Factories;

use App\Models\Currency;
use App\Models\Plan;
use App\Models\TenantSubscription;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSubscription>
 */
class TenantSubscriptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'plan_id' => Plan::factory(),
            'plan_price_id' => null,
            'status' => 'ACTIVE',
            'billing_period' => 'MONTHLY',
            'contracted_currency_id' => Currency::factory(),
            'contracted_unit_amount' => fake()->randomFloat(4, 49, 999),
            'quantity' => 1,
            'starts_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'ends_at' => null,
            'trial_ends_at' => null,
            'canceled_at' => null,
        ];
    }

    /**
     * Indicate that the subscription is still in its trial period.
     */
    public function trialing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'TRIALING',
            'trial_ends_at' => fake()->dateTimeBetween('now', '+1 month'),
        ]);
    }

    /**
     * Indicate that payment is overdue.
     */
    public function pastDue(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'PAST_DUE',
        ]);
    }

    /**
     * Indicate that the subscription has been canceled.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELED',
            'canceled_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    /**
     * Indicate that the subscription has expired.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'EXPIRED',
            'ends_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    /**
     * Bill the subscription quarterly instead of monthly.
     */
    public function quarterly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_period' => 'QUARTERLY',
        ]);
    }

    /**
     * Bill the subscription yearly instead of monthly.
     */
    public function yearly(): static
    {
        return $this->state(fn (array $attributes): array => [
            'billing_period' => 'YEARLY',
        ]);
    }
}
