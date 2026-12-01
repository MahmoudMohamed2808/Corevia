<?php

namespace Database\Factories;

use App\Models\Booking;
use App\Models\BookingAssignment;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingAssignment>
 */
class BookingAssignmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'booking_id' => Booking::factory(),
            'employee_id' => Employee::factory(),
            'status' => 'ASSIGNED',
            'assigned_by_membership_id' => null,
            'assigned_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'responded_at' => null,
        ];
    }

    /**
     * Indicate that the employee accepted the assignment.
     */
    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'ACCEPTED',
            'responded_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }

    /**
     * Indicate that the employee declined the assignment.
     */
    public function declined(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'DECLINED',
            'responded_at' => fake()->dateTimeBetween('-1 week', 'now'),
        ]);
    }
}
