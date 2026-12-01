<?php

namespace Database\Factories;

use App\Enums\SyncStatus;
use App\Models\Device;
use App\Models\SyncBatch;
use App\Models\SyncOperation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SyncOperation>
 */
class SyncOperationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sync_batch_id' => SyncBatch::factory(),
            'device_id' => Device::factory(),
            'operation_uuid' => fake()->unique()->uuid(),
            'sequence_number' => fake()->unique()->numberBetween(1, 1000000),
            'entity_type' => 'AttendanceEvent',
            'entity_public_id' => (string) Str::ulid(),
            'operation_type' => 'CHECK_IN',
            'payload' => [
                'event_uuid' => fake()->uuid(),
                'occurred_at' => now()->toIso8601String(),
            ],
            'client_created_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'server_received_at' => now(),
            'processed_at' => null,
            'status' => SyncStatus::Pending,
            'result_status' => null,
            'result_payload' => null,
            'error_code' => null,
            'error_message' => null,
            'attempts' => 0,
            'created_at' => now(),
        ];
    }

    public function processed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Processed,
            'result_status' => 'ACCEPTED',
            'result_payload' => ['accepted' => true],
            'processed_at' => now(),
        ]);
    }

    public function conflict(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Conflict,
            'result_status' => 'REQUIRES_REVIEW',
            'processed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Rejected,
            'result_status' => 'REJECTED',
            'error_code' => 'VALIDATION_FAILED',
            'error_message' => fake()->sentence(),
            'processed_at' => now(),
        ]);
    }

    public function duplicate(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => SyncStatus::Duplicate,
            'result_payload' => ['duplicate_of' => (string) Str::ulid()],
            'processed_at' => now(),
        ]);
    }
}
