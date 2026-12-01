<?php

namespace Database\Factories;

use App\Models\Addon;
use App\Models\Currency;
use App\Models\TenantSubscription;
use App\Models\TenantSubscriptionAddon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSubscriptionAddon>
 */
class TenantSubscriptionAddonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_subscription_id' => TenantSubscription::factory(),
            'addon_id' => Addon::factory(),
            'addon_price_id' => null,
            'status' => 'ACTIVE',
            'quantity' => 1,
            'contracted_currency_id' => Currency::factory(),
            'contracted_unit_amount' => fake()->randomFloat(4, 5, 500),
            'starts_at' => fake()->dateTimeBetween('-6 months', 'now'),
            'ends_at' => null,
            'canceled_at' => null,
        ];
    }

    /**
     * Indicate that the add-on has been canceled.
     */
    public function canceled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'CANCELED',
            'canceled_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }
}
