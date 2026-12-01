<?php

namespace Database\Factories;

use App\Enums\AttendanceEventType;
use App\Enums\AttendanceSource;
use App\Enums\ValidationStatus;
use App\Models\AttendanceEvent;
use App\Models\Device;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceEvent>
 */
class AttendanceEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $occurredAt = fake()->dateTimeBetween('-2 months', 'now');

        return [
            'event_uuid' => fake()->unique()->uuid(),
            'employee_id' => Employee::factory(),
            'shift_assignment_id' => null,
            'device_id' => null,
            'sync_operation_id' => null,
            'event_type' => AttendanceEventType::CheckIn,
            'source' => AttendanceSource::Online,
            'client_occurred_at' => $occurredAt,
            'client_timezone' => 'Africa/Cairo',
            'client_utc_offset_minutes' => 120,
            'device_clock_offset_seconds' => null,
            'server_received_at' => $occurredAt,
            'normalized_occurred_at' => $occurredAt,
            'latitude' => fake()->latitude(22, 32),
            'longitude' => fake()->longitude(29, 37),
            'location_accuracy_meters' => fake()->randomFloat(2, 5, 100),
            'validation_status' => ValidationStatus::Pending,
            'rejection_reason' => null,
            'metadata' => null,
            'created_at' => now(),
        ];
    }

    public function checkIn(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => AttendanceEventType::CheckIn,
        ]);
    }

    public function checkOut(): static
    {
        return $this->state(fn (array $attributes): array => [
            'event_type' => AttendanceEventType::CheckOut,
        ]);
    }

    public function offline(): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => AttendanceSource::Offline,
            'device_id' => Device::factory(),
            'metadata' => ['queued_offline' => true],
        ]);
    }

    public function accepted(): static
    {
        return $this->state(fn (array $attributes): array => [
            'validation_status' => ValidationStatus::Accepted,
        ]);
    }
}
