<?php

namespace Database\Factories;

use App\Enums\ConflictStatus;
use App\Models\SyncConflict;
use App\Models\SyncOperation;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SyncConflict>
 */
class SyncConflictFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sync_operation_id' => SyncOperation::factory(),
            'entity_type' => 'AttendanceEvent',
            'entity_public_id' => (string) Str::ulid(),
            'conflict_type' => fake()->randomElement([
                'VERSION_MISMATCH',
                'DUPLICATE_EVENT',
                'FIELD_CONFLICT',
            ]),
            'server_snapshot' => ['status' => 'ACCEPTED'],
            'client_snapshot' => ['status' => 'PENDING'],
            'resolution_strategy' => null,
            'resolved_by_user_id' => null,
            'resolved_at' => null,
            'status' => ConflictStatus::Open,
            'created_at' => now(),
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ConflictStatus::Resolved,
            'resolution_strategy' => 'SERVER_WINS',
            'resolved_by_user_id' => User::factory(),
            'resolved_at' => now(),
        ]);
    }

    public function ignored(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ConflictStatus::Ignored,
        ]);
    }
}
