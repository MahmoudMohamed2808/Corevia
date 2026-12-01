<?php

namespace Database\Factories;

use App\Models\SyncServerEvent;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<SyncServerEvent>
 */
class SyncServerEventFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'sequence_number' => fake()->unique()->numberBetween(1, 10000000),
            'entity_type' => 'AttendanceEvent',
            'entity_public_id' => (string) Str::ulid(),
            'event_type' => fake()->randomElement(['CREATED', 'UPDATED', 'DELETED', 'STATUS_CHANGED']),
            'payload' => ['source' => 'server'],
            'created_at' => now(),
        ];
    }
}
