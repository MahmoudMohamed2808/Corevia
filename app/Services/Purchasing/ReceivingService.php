<?php

namespace App\Services\Purchasing;

use App\Enums\MovementType;
use App\Enums\PurchaseStatus;
use App\Events\GoodsReceiptPosted;
use App\Events\GoodsReceiptReceived;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Services\Inventory\StockService;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class ReceivingService
{
    public function __construct(
        protected StockService $stock,
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{
     *     purchase_order_id: int,
     *     warehouse_id: int,
     *     items: array<int, array{
     *         purchase_order_item_id?: int|null,
     *         product_id: int,
     *         variant_id?: int|null,
     *         quantity_received: float,
     *         unit_cost: float
     *     }>,
     *     supplier_delivery_note?: string|null,
     *     notes?: string|null,
     *     received_by_membership_id?: int|null
     * }  $data
     */
    public function receive(array $data): GoodsReceipt
    {
        if ($data['items'] === []) {
            throw new ValidationFailedException('A goods receipt requires at least one item.');
        }

        /** @var GoodsReceipt $receipt */
        $receipt = DB::transaction(function () use ($data): GoodsReceipt {
            /** @var GoodsReceipt $receipt */
            $receipt = GoodsReceipt::query()->create([
                'purchase_order_id' => (int) $data['purchase_order_id'],
                'warehouse_id' => (int) $data['warehouse_id'],
                'supplier_delivery_note' => $data['supplier_delivery_note'] ?? null,
                'status' => 'DRAFT',
                'notes' => $data['notes'] ?? null,
                'received_by_membership_id' => $data['received_by_membership_id'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                GoodsReceiptItem::query()->create([
                    'goods_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $item['purchase_order_item_id'] ?? null,
                    'product_id' => (int) $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity_received' => (float) $item['quantity_received'],
                    'unit_cost' => (float) $item['unit_cost'],
                ]);
            }

            DB::afterCommit(function () use ($receipt): void {
                event(new GoodsReceiptReceived($receipt));
            });

            return $receipt;
        });

        return $receipt;
    }

    public function post(GoodsReceipt $receipt, ?int $membershipId = null): GoodsReceipt
    {
        if ($receipt->status !== 'DRAFT') {
            throw new InvalidTransitionException("Cannot post a goods receipt in status {$receipt->status}.");
        }

        DB::transaction(function () use ($receipt, $membershipId): void {
            /** @var PurchaseOrder $order */
            $order = PurchaseOrder::query()->findOrFail($receipt->purchase_order_id);

            if (in_array($order->status, [PurchaseStatus::Cancelled, PurchaseStatus::Closed], true)) {
                throw new InvalidTransitionException('Cannot receive stock against a closed or cancelled order.');
            }

            foreach ($receipt->items as $item) {
                $quantity = (float) $item->quantity_received;

                $movement = $this->stock->post([
                    'warehouse_id' => (int) $receipt->warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'variant_id' => $item->variant_id === null ? null : (int) $item->variant_id,
                    'movement_type' => MovementType::Receipt,
                    'quantity' => $quantity,
                    'unit_cost' => (float) $item->unit_cost,
                    'reference_type' => 'goods_receipt',
                    'reference_public_id' => $receipt->public_id,
                    'work_order_id' => null,
                    'created_by_membership_id' => $membershipId,
                    'notes' => "Goods receipt {$receipt->receipt_number}.",
                ]);

                $item->stock_movement_id = $movement->id;
                $item->save();

                if ($item->purchase_order_item_id !== null) {
                    /** @var PurchaseOrderItem $orderItem */
                    $orderItem = $item->purchaseOrderItem;
                    $newReceived = (float) $orderItem->quantity_received + $quantity;

                    if ($newReceived > (float) $orderItem->quantity_ordered) {
                        throw new ValidationFailedException(
                            "Receiving {$newReceived} units exceeds the ordered quantity for product {$orderItem->product_id}.",
                        );
                    }

                    $orderItem->quantity_received = $newReceived;
                    $orderItem->save();
                }
            }

            $fullyReceived = $order->items()
                ->whereColumn('quantity_received', '<', 'quantity_ordered')
                ->doesntExist();

            $order->status = $fullyReceived ? PurchaseStatus::Received : PurchaseStatus::PartiallyReceived;
            $order->save();

            $receipt->status = 'POSTED';
            $receipt->received_at = $this->clock->now();
            $receipt->received_by_membership_id = $membershipId ?? $receipt->received_by_membership_id;
            $receipt->save();

            DB::afterCommit(function () use ($receipt): void {
                event(new GoodsReceiptPosted($receipt));
            });
        });

        return $receipt;
    }
}
