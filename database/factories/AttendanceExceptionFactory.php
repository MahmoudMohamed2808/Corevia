<?php

namespace Database\Factories;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Models\AttendanceException;
use App\Models\Employee;
use App\Models\TenantMembership;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceException>
 */
class AttendanceExceptionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'attendance_record_id' => null,
            'attendance_event_id' => null,
            'shift_assignment_id' => null,
            'exception_code' => fake()->randomElement([
                'MISSING_CHECK_IN',
                'MISSING_CHECK_OUT',
                'LOCATION_MISMATCH',
                'DUPLICATE_EVENT',
                'EXCESSIVE_WORK_HOURS',
            ]),
            'severity' => ExceptionSeverity::Warning,
            'description' => fake()->optional()->sentence(),
            'evidence' => null,
            'status' => ExceptionStatus::Open,
            'resolved_by_membership_id' => null,
            'resolution_note' => null,
            'resolved_at' => null,
            'created_at' => now(),
        ];
    }

    public function critical(): static
    {
        return $this->state(fn (array $attributes): array => [
            'severity' => ExceptionSeverity::Critical,
        ]);
    }

    public function inReview(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExceptionStatus::InReview,
        ]);
    }

    public function resolved(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ExceptionStatus::Resolved,
            'resolved_by_membership_id' => TenantMembership::factory(),
            'resolution_note' => fake()->sentence(),
            'resolved_at' => now(),
        ]);
    }
}
