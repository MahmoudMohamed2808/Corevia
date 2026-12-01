<?php

namespace Database\Factories;

use App\Enums\VisitStatus;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\Visit;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Visit>
 */
class VisitFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'employee_id' => Employee::factory(),
            'branch_id' => Branch::factory(),
            'visit_number' => 1,
            'status' => VisitStatus::Scheduled,
            'scheduled_start_at' => fake()->dateTimeBetween('now', '+2 weeks'),
            'scheduled_end_at' => null,
            'checked_in_at' => null,
            'checked_out_at' => null,
            'check_in_latitude' => null,
            'check_in_longitude' => null,
            'check_in_accuracy_meters' => null,
            'check_out_latitude' => null,
            'check_out_longitude' => null,
            'check_out_accuracy_meters' => null,
            'source' => 'ONLINE',
            'notes' => null,
            'created_by_membership_id' => null,
        ];
    }

    public function enRoute(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitStatus::EnRoute,
        ]);
    }

    public function onSite(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitStatus::OnSite,
            'checked_in_at' => fake()->dateTimeBetween('-1 week', 'now'),
            'check_in_latitude' => fake()->latitude(-37, 37),
            'check_in_longitude' => fake()->longitude(-25, 60),
            'check_in_accuracy_meters' => fake()->randomFloat(2, 2, 30),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitStatus::Completed,
            'checked_in_at' => fake()->dateTimeBetween('-1 week', '-2 hours'),
            'checked_out_at' => fake()->dateTimeBetween('-1 hour', 'now'),
            'check_in_latitude' => fake()->latitude(-37, 37),
            'check_in_longitude' => fake()->longitude(-25, 60),
            'check_out_latitude' => fake()->latitude(-37, 37),
            'check_out_longitude' => fake()->longitude(-25, 60),
        ]);
    }

    public function offline(): static
    {
        return $this->state(fn (array $attributes): array => [
            'source' => 'OFFLINE',
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitStatus::Cancelled,
        ]);
    }

    public function noShow(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => VisitStatus::NoShow,
        ]);
    }
}
