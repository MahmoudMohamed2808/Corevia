<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CustomerNotificationPreference>
 */
class CustomerNotificationPreferenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'allow_email' => true,
            'allow_sms' => true,
            'allow_whatsapp' => true,
            'booking_updates' => true,
            'invoice_reminders' => true,
            'marketing' => false,
        ];
    }

    /**
     * Indicate that the customer opted out of all notifications.
     */
    public function optedOut(): static
    {
        return $this->state(fn (array $attributes): array => [
            'allow_email' => false,
            'allow_sms' => false,
            'allow_whatsapp' => false,
            'booking_updates' => false,
            'invoice_reminders' => false,
            'marketing' => false,
        ]);
    }

    /**
     * Indicate that the customer accepts marketing messages.
     */
    public function withMarketing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'marketing' => true,
        ]);
    }
}
