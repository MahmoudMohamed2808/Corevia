<?php

namespace Database\Factories;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationChannel;
use App\Models\Customer;
use App\Models\NotificationTemplate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<NotificationDelivery>
 */
class NotificationDeliveryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'notification_template_id' => null,
            'channel' => NotificationChannel::Email,
            'recipient_type' => Customer::class,
            'recipient_id' => Customer::factory(),
            'recipient_address' => fake()->safeEmail(),
            'subject' => fake()->sentence(),
            'body' => fake()->paragraph(),
            'related_type' => null,
            'related_public_id' => null,
            'status' => DeliveryStatus::Queued,
            'provider_message_id' => null,
            'error_message' => null,
            'attempts' => 0,
            'scheduled_at' => null,
            'sent_at' => null,
        ];
    }

    /**
     * Render the delivery from a stored template.
     */
    public function fromTemplate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'notification_template_id' => NotificationTemplate::factory(),
        ]);
    }

    /**
     * Indicate that the notification reached its recipient.
     */
    public function delivered(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeliveryStatus::Delivered,
            'attempts' => 1,
            'sent_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that delivery failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeliveryStatus::Failed,
            'attempts' => 3,
            'error_message' => fake()->sentence(),
        ]);
    }
}
