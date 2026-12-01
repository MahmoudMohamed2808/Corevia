<?php

namespace Database\Factories;

use App\Enums\NotificationChannel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationTemplate>
 */
class NotificationTemplateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'NOTIF-'.fake()->unique()->numerify('###'),
            'channel' => NotificationChannel::Email,
            'locale' => 'ar',
            'subject' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'variables' => ['customer_name', 'invoice_number'],
            'is_active' => true,
        ];
    }

    /**
     * Use the SMS channel.
     */
    public function sms(): static
    {
        return $this->state(fn (array $attributes): array => [
            'channel' => NotificationChannel::Sms,
        ]);
    }

    /**
     * Use the WhatsApp channel.
     */
    public function whatsapp(): static
    {
        return $this->state(fn (array $attributes): array => [
            'channel' => NotificationChannel::Whatsapp,
        ]);
    }

    /**
     * Indicate that the template is disabled.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
