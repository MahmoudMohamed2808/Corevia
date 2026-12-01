<?php

namespace App\Services\WorkOrder;

use App\Enums\WorkOrderStatus;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\TenantMembership;
use App\Models\WorkOrder;
use App\Models\WorkOrderStatusHistory;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

/**
 * The single writer of work-order status. Every transition is persisted to
 * work_order_status_history in the same transaction as the status change.
 */
class WorkOrderStateMachine
{
    public function __construct(protected ClockService $clock) {}

    /**
     * Transitions keyed by the current status value. An explicit entry in
     * config/state-machines.php wins over the enum declaration.
     *
     * @return array<string, array<int, string>>
     */
    public function allowed(): array
    {
        $declared = WorkOrderStatus::allowedTransitions();

        $transitions = [];

        foreach (WorkOrderStatus::cases() as $status) {
            $configured = config('state-machines.WorkOrderStatus.'.$status->value);

            $transitions[$status->value] = is_array($configured)
                ? array_values($configured)
                : ($declared[$status->value] ?? []);
        }

        return $transitions;
    }

    public function transition(
        WorkOrder $workOrder,
        WorkOrderStatus $to,
        ?string $reason = null,
        ?TenantMembership $changedBy = null,
    ): WorkOrder {
        $from = $workOrder->status;

        if ($from === $to || ! in_array($to->value, $this->allowed()[$from->value] ?? [], true)) {
            throw new InvalidTransitionException(
                sprintf(
                    'Cannot transition work order %d from %s to %s.',
                    $workOrder->id,
                    $from->value,
                    $to->value,
                ),
            );
        }

        return DB::transaction(function () use ($workOrder, $from, $to, $reason, $changedBy): WorkOrder {
            $workOrder->status = $to;
            $workOrder->save();

            $history = new WorkOrderStatusHistory([
                'work_order_id' => $workOrder->id,
                'from_status' => $from,
                'to_status' => $to,
                'reason' => $reason,
                'changed_by_membership_id' => $changedBy?->id,
            ]);

            // This table has created_at only, so Eloquent's automatic
            // updated_at handling must be disabled for this instance.
            $history->timestamps = false;
            $history->created_at = $this->clock->now();
            $history->save();

            return $workOrder;
        });
    }
}
