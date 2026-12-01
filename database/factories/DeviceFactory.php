<?php

namespace Database\Factories;

use App\Enums\DeviceStatus;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'device_uuid' => fake()->unique()->uuid(),
            'device_name' => fake()->randomElement(['Pixel 8', 'iPhone 15', 'Field Tablet', 'Technician Phone']),
            'platform' => fake()->randomElement(['ANDROID', 'IOS', 'WEB', 'PWA']),
            'app_version' => fake()->numerify('2.#.#'),
            'os_version' => fake()->randomElement(['Android 14', 'iOS 17', 'Windows 11']),
            'last_ip' => fake()->ipv4(),
            'last_seen_at' => now(),
            'last_sync_at' => now(),
            'status' => DeviceStatus::Active,
            'revoked_at' => null,
            'created_at' => now(),
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeviceStatus::Revoked,
            'revoked_at' => now(),
        ]);
    }

    public function blocked(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => DeviceStatus::Blocked,
        ]);
    }
}
