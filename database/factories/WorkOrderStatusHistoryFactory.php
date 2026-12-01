<?php

namespace Database\Factories;

use App\Enums\WorkOrderStatus;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusHistory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkOrderStatusHistory>
 */
class WorkOrderStatusHistoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'work_order_id' => WorkOrder::factory(),
            'from_status' => WorkOrderStatus::Draft,
            'to_status' => WorkOrderStatus::Scheduled,
            'reason' => null,
            'changed_by_membership_id' => null,
            'changed_by_user_id' => null,
        ];
    }

    public function transition(WorkOrderStatus $from, WorkOrderStatus $to): static
    {
        return $this->state(fn (array $attributes): array => [
            'from_status' => $from,
            'to_status' => $to,
        ]);
    }
}
