<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Enums\ValidationStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceRecord>
 */
class AttendanceRecordFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_id' => Employee::factory(),
            'shift_assignment_id' => ShiftAssignment::factory(),
            'attendance_date' => fake()->dateTimeBetween('-2 months', 'now')->format('Y-m-d'),
            'attendance_status' => AttendanceStatus::Pending,
            'first_check_in_at' => null,
            'last_check_out_at' => null,
            'worked_minutes' => 0,
            'break_minutes' => 0,
            'late_minutes' => 0,
            'early_leave_minutes' => 0,
            'overtime_minutes' => 0,
            'validation_status' => ValidationStatus::Pending,
            'applied_attendance_policy_id' => null,
            'policy_snapshot' => null,
            'calculated_at' => null,
            'reviewed_by_membership_id' => null,
            'reviewed_at' => null,
            'notes' => fake()->optional()->sentence(),
            'created_at' => now(),
        ];
    }

    public function present(): static
    {
        return $this->state(fn (array $attributes): array => [
            'attendance_status' => AttendanceStatus::Present,
            'first_check_in_at' => now()->setTime(8, 0),
            'last_check_out_at' => now()->setTime(16, 0),
            'worked_minutes' => 450,
            'break_minutes' => 30,
        ]);
    }

    public function absent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'attendance_status' => AttendanceStatus::Absent,
        ]);
    }

    public function validated(): static
    {
        return $this->state(fn (array $attributes): array => [
            'validation_status' => ValidationStatus::Validated,
            'calculated_at' => now(),
        ]);
    }

    public function requiresReview(): static
    {
        return $this->state(fn (array $attributes): array => [
            'validation_status' => ValidationStatus::RequiresReview,
        ]);
    }
}
