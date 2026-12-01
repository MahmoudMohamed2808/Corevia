<?php

namespace Database\Factories;

use App\Enums\SyncStatus;
use App\Models\Device;
use App\Models\SyncBatch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SyncBatch>
 */
class SyncBatchFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'user_id' => User::factory(),
            'batch_uuid' => fake()->unique()->uuid(),
            'operation_count' => fake()->numberBetween(0, 50),
            'status' => SyncStatus::Received,
            'received_at' => now(),
            'processed_at' => null,
            'created_at' => now(),
        ];
    }

    public function processing(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Processing,
        ]);
    }

    public function processed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Processed,
            'processed_at' => now(),
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Partial,
            'processed_at' => now(),
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Failed,
            'processed_at' => now(),
        ]);
    }
}
