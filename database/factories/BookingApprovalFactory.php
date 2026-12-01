<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingApproval;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingApproval>
 */
class BookingApprovalFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'decision' => 'APPROVED',
            'reason' => null,
            'decided_by_membership_id' => null,
            'decided_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ];
    }

    /**
     * Indicate that the booking was rejected; a reason is required by the schema.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'decision' => 'REJECTED',
            'reason' => fake()->sentence(),
        ]);
    }
}
