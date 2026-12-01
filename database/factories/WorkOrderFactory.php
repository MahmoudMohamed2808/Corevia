<?php

namespace Database\Factories;

use App\Enums\Priority;
use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderType;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\WorkOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrder>
 */
class WorkOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            // Numbered explicitly so factory use does not require a seeded DocumentSequence.
            'work_order_number' => 'WO-'.fake()->unique()->numerify('######'),
            'booking_id' => null,
            'customer_id' => Customer::factory(),
            'customer_site_id' => null,
            'asset_id' => null,
            'customer_agreement_id' => null,
            'branch_id' => Branch::factory(),
            'service_id' => null,
            'service_package_id' => null,
            'work_type' => WorkOrderType::Repair,
            'priority' => Priority::Normal,
            'status' => WorkOrderStatus::Draft,
            'source' => 'MANUAL',
            'is_warranty' => false,
            'sla_due_at' => fake()->dateTimeBetween('+1 day', '+1 month'),
            'scheduled_start_at' => null,
            'scheduled_end_at' => null,
            'description' => fake()->sentence(),
            'internal_note' => null,
            'estimated_total' => fake()->randomFloat(4, 100, 5000),
            'actual_total' => null,
            'created_by_membership_id' => null,
            'closed_at' => null,
            'closed_by_membership_id' => null,
            'cancelled_at' => null,
            'cancellation_reason' => null,
        ];
    }

    public function scheduled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkOrderStatus::Scheduled,
            'scheduled_start_at' => fake()->dateTimeBetween('now', '+2 weeks'),
        ]);
    }

    public function assigned(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkOrderStatus::Assigned,
        ]);
    }

    public function inProgress(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkOrderStatus::InProgress,
            'scheduled_start_at' => fake()->dateTimeBetween('-3 days', 'now'),
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkOrderStatus::Completed,
            'actual_total' => fake()->randomFloat(4, 100, 5000),
            'closed_at' => fake()->dateTimeBetween('-1 month', 'now'),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => WorkOrderStatus::Cancelled,
            'cancelled_at' => fake()->dateTimeBetween('-1 month', 'now'),
            'cancellation_reason' => fake()->sentence(),
        ]);
    }

    public function urgent(): static
    {
        return $this->state(fn (array $attributes): array => [
            'priority' => Priority::Urgent,
        ]);
    }

    public function warranty(): static
    {
        return $this->state(fn (array $attributes): array => [
            'work_type' => WorkOrderType::Warranty,
            'is_warranty' => true,
        ]);
    }
}
