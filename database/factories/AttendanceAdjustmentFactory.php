<?php

namespace Database\Factories;

use App\Enums\AdjustmentStatus;
use App\Enums\AttendanceEventType;
use App\Models\AttendanceAdjustment;
use App\Models\AttendanceRecord;
use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceAdjustment>
 */
class AttendanceAdjustmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'attendance_record_id' => AttendanceRecord::factory(),
            'target_event_id' => null,
            'requested_by_membership_id' => TenantMembership::factory(),
            'proposed_event_type' => AttendanceEventType::CheckIn,
            'proposed_occurred_at' => fake()->dateTimeBetween('-2 months', 'now'),
            'original_snapshot' => null,
            'reason' => fake()->sentence(),
            'status' => AdjustmentStatus::Pending,
            'reviewed_by_membership_id' => null,
            'reviewed_at' => null,
            'decision_note' => null,
            'resulting_event_id' => null,
            'created_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AdjustmentStatus::Approved,
            'reviewed_by_membership_id' => TenantMembership::factory(),
            'reviewed_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => AdjustmentStatus::Rejected,
            'reviewed_by_membership_id' => TenantMembership::factory(),
            'reviewed_at' => now(),
            'decision_note' => fake()->sentence(),
        ]);
    }
}
