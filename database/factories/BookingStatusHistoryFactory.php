<?php

namespace Database\Factories;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingStatusHistory>
 */
class BookingStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'from_status' => null,
            'to_status' => BookingStatus::Requested->value,
            'reason' => fake()->optional()->sentence(),
            'changed_by_membership_id' => null,
            'changed_by_user_id' => null,
        ];
    }

    /**
     * Record a transition to the approved state.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'from_status' => BookingStatus::Requested->value,
            'to_status' => BookingStatus::Approved->value,
        ]);
    }

    /**
     * Record a transition to the cancelled state.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'from_status' => BookingStatus::Confirmed->value,
            'to_status' => BookingStatus::Cancelled->value,
            'reason' => 'طلب العميل',
        ]);
    }
}
