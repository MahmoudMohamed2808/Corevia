<?php

namespace Database\Factories;

use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BookingSlot>
 */
class BookingSlotFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startAt = fake()->dateTimeBetween('now', '+1 month');

        return [
            'branch_id' => Branch::factory(),
            'service_id' => Service::factory(),
            'slot_start_at' => $startAt,
            'slot_end_at' => (clone $startAt)->modify('+1 hour'),
            'capacity' => 1,
            'booked_count' => 0,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the slot is fully booked.
     */
    public function full(): static
    {
        return $this->state(fn (array $attributes): array => [
            'capacity' => 1,
            'booked_count' => 1,
        ]);
    }

    /**
     * Indicate that the slot is no longer offered.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
