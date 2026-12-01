<?php

namespace App\Services\WorkOrder;

use App\Enums\Priority;
use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderType;
use App\Events\WorkOrderCreated;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Services\Support\ClockService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Owns the work-order lifecycle from draft creation through cancellation.
 * Document numbers are allocated by the HasSequenceNumber model hook.
 */
class WorkOrderService
{
    public function __construct(
        protected ClockService $clock,
        protected WorkOrderStateMachine $stateMachine,
    ) {}

    /**
     * @param  array{
     *     customer_id: int,
     *     branch_id: int,
     *     work_type?: WorkOrderType|string,
     *     priority?: Priority|string,
     *     customer_site_id?: int|null,
     *     asset_id?: int|null,
     *     booking_id?: int|null,
     *     customer_agreement_id?: int|null,
     *     service_id?: int|null,
     *     service_package_id?: int|null,
     *     source?: string,
     *     is_warranty?: bool,
     *     sla_due_at?: CarbonInterface|null,
     *     scheduled_start_at?: CarbonInterface|null,
     *     scheduled_end_at?: CarbonInterface|null,
     *     description?: string|null,
     *     internal_note?: string|null,
     *     estimated_total?: float|int|string|null,
     *     created_by_membership_id?: int|null
     * }  $data
     */
    public function create(array $data): WorkOrder
    {
        if (! isset($data['customer_id'], $data['branch_id'])) {
            throw new ValidationFailedException('A customer and a branch are required to create a work order.');
        }

        return DB::transaction(function () use ($data): WorkOrder {
            $workOrder = WorkOrder::query()->create([
                'customer_id' => $data['customer_id'],
                'branch_id' => $data['branch_id'],
                'customer_site_id' => $data['customer_site_id'] ?? null,
                'asset_id' => $data['asset_id'] ?? null,
                'booking_id' => $data['booking_id'] ?? null,
                'customer_agreement_id' => $data['customer_agreement_id'] ?? null,
                'service_id' => $data['service_id'] ?? null,
                'service_package_id' => $data['service_package_id'] ?? null,
                'work_type' => $data['work_type'] ?? WorkOrderType::Repair,
                'priority' => $data['priority'] ?? Priority::Normal,
                'status' => WorkOrderStatus::Draft,
                'source' => $data['source'] ?? 'MANUAL',
                'is_warranty' => $data['is_warranty'] ?? false,
                'sla_due_at' => $data['sla_due_at'] ?? null,
                'scheduled_start_at' => $data['scheduled_start_at'] ?? null,
                'scheduled_end_at' => $data['scheduled_end_at'] ?? null,
                'description' => $data['description'] ?? null,
                'internal_note' => $data['internal_note'] ?? null,
                'estimated_total' => $data['estimated_total'] ?? 0,
                'created_by_membership_id' => $data['created_by_membership_id'] ?? null,
            ]);

            DB::afterCommit(function () use ($workOrder): void {
                event(new WorkOrderCreated($workOrder));
            });

            return $workOrder;
        });
    }

    /**
     * @param  array{
     *     customer_id?: int,
     *     customer_site_id?: int|null,
     *     asset_id?: int|null,
     *     booking_id?: int|null,
     *     customer_agreement_id?: int|null,
     *     service_id?: int|null,
     *     service_package_id?: int|null,
     *     work_type?: WorkOrderType|string,
     *     priority?: Priority|string,
     *     description?: string|null,
     *     internal_note?: string|null,
     *     sla_due_at?: CarbonInterface|null,
     *     scheduled_start_at?: CarbonInterface|null,
     *     scheduled_end_at?: CarbonInterface|null,
     *     is_warranty?: bool
     * }  $data
     */
    public function update(WorkOrder $workOrder, array $data): WorkOrder
    {
        $this->assertEditable($workOrder);

        $allowed = [
            'customer_id', 'customer_site_id', 'asset_id', 'booking_id',
            'customer_agreement_id', 'service_id', 'service_package_id',
            'work_type', 'priority', 'description', 'internal_note',
            'sla_due_at', 'scheduled_start_at', 'scheduled_end_at', 'is_warranty',
        ];

        return DB::transaction(function () use ($workOrder, $data, $allowed): WorkOrder {
            $workOrder->fill(array_intersect_key($data, array_flip($allowed)));
            $workOrder->save();

            return $workOrder;
        });
    }

    /**
     * @param  array{
     *     item_type: string,
     *     quantity: float|int|string,
     *     unit_price: float|int|string,
     *     service_id?: int|null,
     *     product_id?: int|null,
     *     tax_rate_id?: int|null,
     *     description?: string|null,
     *     discount_amount?: float|int|string,
     *     tax_percent?: float|int|string,
     *     is_estimate?: bool,
     *     is_billable?: bool,
     *     sort_order?: int
     * }  $data
     */
    public function addItem(WorkOrder $workOrder, array $data): WorkOrderItem
    {
        $this->assertEditable($workOrder);

        $quantity = (float) $data['quantity'];
        $unitPrice = (float) $data['unit_price'];

        if ($quantity <= 0 || $unitPrice < 0) {
            throw new ValidationFailedException('Item quantity must be positive and unit price non-negative.');
        }

        $discount = (float) ($data['discount_amount'] ?? 0);
        $taxPercent = (float) ($data['tax_percent'] ?? 0);
        $lineTotal = round(max(0.0, $quantity * $unitPrice - $discount) * (1 + $taxPercent / 100), 4);

        return DB::transaction(function () use ($workOrder, $data, $quantity, $unitPrice, $discount, $taxPercent, $lineTotal): WorkOrderItem {
            $item = WorkOrderItem::query()->create([
                'work_order_id' => $workOrder->id,
                'item_type' => $data['item_type'],
                'service_id' => $data['service_id'] ?? null,
                'product_id' => $data['product_id'] ?? null,
                'tax_rate_id' => $data['tax_rate_id'] ?? null,
                'description' => $data['description'] ?? $data['item_type'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_amount' => $discount,
                'tax_percent' => $taxPercent,
                'tax_amount' => round($lineTotal - max(0.0, $quantity * $unitPrice - $discount), 4),
                'line_total' => $lineTotal,
                'is_estimate' => $data['is_estimate'] ?? false,
                'is_billable' => $data['is_billable'] ?? true,
                'sort_order' => $data['sort_order'] ?? 0,
            ]);

            $this->calculateTotals($workOrder);

            return $item;
        });
    }

    public function calculateTotals(WorkOrder $workOrder): WorkOrder
    {
        return DB::transaction(function () use ($workOrder): WorkOrder {
            $total = (float) $workOrder->items()
                ->where('is_billable', true)
                ->where('is_estimate', false)
                ->sum('line_total');

            $workOrder->estimated_total = round($total, 4);

            if (in_array($workOrder->status, [WorkOrderStatus::Completed, WorkOrderStatus::Closed], true)) {
                $workOrder->actual_total = round($total, 4);
            }

            $workOrder->save();

            return $workOrder;
        });
    }

    public function cancel(WorkOrder $workOrder, ?string $reason = null): WorkOrder
    {
        if ($reason === null || trim($reason) === '') {
            throw new ValidationFailedException('A cancellation reason is required.');
        }

        return DB::transaction(function () use ($workOrder, $reason): WorkOrder {
            // The schema requires cancelled_at whenever the status is CANCELLED.
            $workOrder->cancelled_at = $this->clock->now();
            $workOrder->cancellation_reason = $reason;
            $workOrder->save();

            return $this->stateMachine->transition($workOrder, WorkOrderStatus::Cancelled, $reason);
        });
    }

    private function assertEditable(WorkOrder $workOrder): void
    {
        if ($workOrder->status?->isFinal()) {
            throw new ValidationFailedException('A closed work order can no longer be modified.');
        }
    }
}
