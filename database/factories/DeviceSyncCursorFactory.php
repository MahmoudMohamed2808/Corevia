<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\DeviceSyncCursor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeviceSyncCursor>
 */
class DeviceSyncCursorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'resource_type' => fake()->randomElement([
                'ATTENDANCE_EVENTS',
                'WORK_ORDERS',
                'VISITS',
            ]),
            'last_server_sequence' => 0,
            'last_synced_at' => null,
            'created_at' => now(),
        ];
    }

    public function synced(): static
    {
        return $this->state(fn (array $attributes): array => [
            'last_server_sequence' => fake()->numberBetween(1, 100000),
            'last_synced_at' => now(),
        ]);
    }
}
