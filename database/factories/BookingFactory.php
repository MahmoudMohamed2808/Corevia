<?php

namespace Database\Factories;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Enums\Priority;
use App\Models\Booking;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Booking>
 */
class BookingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'customer_site_id' => null,
            'customer_contact_id' => null,
            'asset_id' => null,
            'branch_id' => Branch::factory(),
            'service_id' => Service::factory(),
            'service_package_id' => null,
            'booking_slot_id' => null,
            'booking_mode' => BookingMode::Approval,
            'status' => BookingStatus::Requested,
            'source' => 'STAFF',
            'priority' => Priority::Normal,
            'requested_start_at' => fake()->dateTimeBetween('now', '+1 month'),
            'requested_end_at' => null,
            'confirmed_start_at' => null,
            'confirmed_end_at' => null,
            'customer_note' => fake()->optional()->sentence(),
            'internal_note' => null,
            'cancellation_reason' => null,
            'created_by_membership_id' => null,
            'customer_user_id' => null,
            'approved_at' => null,
            'approved_by_membership_id' => null,
            'converted_at' => null,
        ];
    }

    /**
     * Indicate that the booking does not require an approval step.
     */
    public function direct(): static
    {
        return $this->state(fn (array $attributes): array => [
            'booking_mode' => BookingMode::Direct,
        ]);
    }

    /**
     * Indicate that the booking has been approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BookingStatus::Approved,
            'approved_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the booking has been confirmed with a slot.
     */
    public function confirmed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BookingStatus::Confirmed,
            'confirmed_start_at' => fake()->dateTimeBetween('now', '+1 month'),
        ]);
    }

    /**
     * Indicate that the booking was cancelled.
     */
    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => BookingStatus::Cancelled,
            'cancellation_reason' => fake()->sentence(),
        ]);
    }

    /**
     * Indicate that the booking is high priority.
     */
    public function highPriority(): static
    {
        return $this->state(fn (array $attributes): array => [
            'priority' => Priority::High,
        ]);
    }
}
