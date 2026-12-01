<?php

namespace App\Services\Purchasing;

use App\Enums\PurchaseStatus;
use App\Events\PurchaseOrderCancelled;
use App\Events\PurchaseOrderClosed;
use App\Events\PurchaseOrderCreated;
use App\Events\PurchaseOrderSent;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;

class PurchaseOrderService
{
    public function __construct(
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{
     *     supplier_id: int,
     *     branch_id: int,
     *     warehouse_id: int,
     *     currency_id: int,
     *     items: array<int, array{
     *         product_id: int,
     *         variant_id?: int|null,
     *         quantity_ordered: float,
     *         unit_cost: float,
     *         description?: string|null,
     *         discount_amount?: float,
     *         tax_rate_id?: int|null,
     *         tax_percent?: float,
     *         tax_amount?: float,
     *         sort_order?: int
     *     }>,
     *     purchase_request_id?: int|null,
     *     order_date?: CarbonImmutable|string|null,
     *     expected_date?: CarbonImmutable|string|null,
     *     exchange_rate?: float,
     *     notes?: string|null,
     *     created_by_membership_id?: int|null
     * }  $data
     */
    public function create(array $data): PurchaseOrder
    {
        if ($data['items'] === []) {
            throw new InvalidTransitionException('A purchase order requires at least one item.');
        }

        /** @var PurchaseOrder $order */
        $order = DB::transaction(function () use ($data): PurchaseOrder {
            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;

            foreach ($data['items'] as $item) {
                $base = (float) $item['quantity_ordered'] * (float) $item['unit_cost'];
                $discount = (float) ($item['discount_amount'] ?? 0);
                $tax = (float) ($item['tax_amount'] ?? 0);

                $subtotal += $base;
                $discountTotal += $discount;
                $taxTotal += $tax;
            }

            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::query()->create([
                'supplier_id' => (int) $data['supplier_id'],
                'branch_id' => (int) $data['branch_id'],
                'warehouse_id' => (int) $data['warehouse_id'],
                'purchase_request_id' => $data['purchase_request_id'] ?? null,
                'currency_id' => (int) $data['currency_id'],
                'exchange_rate' => (float) ($data['exchange_rate'] ?? 1),
                'status' => PurchaseStatus::Draft,
                'order_date' => $data['order_date'] ?? $this->clock->today()->toDateString(),
                'expected_date' => $data['expected_date'] ?? null,
                'subtotal' => round($subtotal, 4),
                'discount_total' => round($discountTotal, 4),
                'tax_total' => round($taxTotal, 4),
                'total' => round($subtotal - $discountTotal + $taxTotal, 4),
                'notes' => $data['notes'] ?? null,
                'created_by_membership_id' => $data['created_by_membership_id'] ?? null,
            ]);

            foreach ($data['items'] as $sortOrder => $item) {
                $quantity = (float) $item['quantity_ordered'];
                $unitCost = (float) $item['unit_cost'];
                $discount = (float) ($item['discount_amount'] ?? 0);
                $tax = (float) ($item['tax_amount'] ?? 0);

                PurchaseOrderItem::query()->create([
                    'purchase_order_id' => $order->id,
                    'product_id' => (int) $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'description' => $item['description'] ?? null,
                    'quantity_ordered' => $quantity,
                    'quantity_received' => 0,
                    'unit_cost' => $unitCost,
                    'discount_amount' => $discount,
                    'tax_rate_id' => $item['tax_rate_id'] ?? null,
                    'tax_percent' => (float) ($item['tax_percent'] ?? 0),
                    'tax_amount' => $tax,
                    'line_total' => round($quantity * $unitCost - $discount + $tax, 4),
                    'sort_order' => (int) ($item['sort_order'] ?? $sortOrder),
                ]);
            }

            DB::afterCommit(function () use ($order): void {
                event(new PurchaseOrderCreated($order));
            });

            return $order;
        });

        return $order;
    }

    public function send(PurchaseOrder $order): PurchaseOrder
    {
        $this->transition($order, PurchaseStatus::Sent, function () use ($order): void {
            event(new PurchaseOrderSent($order));
        });

        return $order;
    }

    public function close(PurchaseOrder $order): PurchaseOrder
    {
        $this->transition($order, PurchaseStatus::Closed, function () use ($order): void {
            event(new PurchaseOrderClosed($order));
        });

        return $order;
    }

    public function cancel(PurchaseOrder $order): PurchaseOrder
    {
        $this->transition($order, PurchaseStatus::Cancelled, function () use ($order): void {
            event(new PurchaseOrderCancelled($order));
        });

        return $order;
    }

    /** @param  null|Closure(): void  $onCommitted */
    private function transition(PurchaseOrder $order, PurchaseStatus $to, ?Closure $onCommitted = null): void
    {
        DB::transaction(function () use ($order, $to, $onCommitted): void {
            if (! $order->canTransitionTo($to)) {
                throw new InvalidTransitionException(
                    "Cannot transition a purchase order from {$order->status->value} to {$to->value}.",
                );
            }

            $order->status = $to;
            $order->save();

            if ($onCommitted !== null) {
                DB::afterCommit($onCommitted);
            }
        });
    }
}
