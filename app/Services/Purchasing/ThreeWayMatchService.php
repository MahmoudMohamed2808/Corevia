<?php

namespace App\Services\Purchasing;

use App\Events\ThreeWayMatchBypassed;
use App\Events\ThreeWayMatched;
use App\Events\ThreeWayMatchVarianceDetected;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseOrder;
use App\Models\SupplierInvoice;
use Illuminate\Support\Facades\DB;

/**
 * Compares the purchase order, the goods received and the supplier invoice by
 * product/variant. V1 keeps the detailed lines in the returned array; the
 * aggregate variance is persisted on the invoice.
 */
class ThreeWayMatchService
{
    private const TOLERANCE = 0.01;

    /**
     * @return array{
     *     quantity_variance: float,
     *     amount_variance: float,
     *     absolute_variance: float,
     *     lines: array<int, array{
     *         product_id: int,
     *         variant_id: int|null,
     *         ordered_quantity: float,
     *         received_quantity: float,
     *         billed_quantity: float,
     *         quantity_variance: float,
     *         expected_amount: float,
     *         billed_amount: float,
     *         amount_variance: float
     *     }>
     * }
     */
    public function variance(SupplierInvoice $invoice): array
    {
        $order = $this->resolveOrder($invoice);

        /** @var array<int|string, array{quantity_ordered: float, unit_cost: float}> $ordered */
        $ordered = [];
        foreach ($order->items as $item) {
            $key = $this->lineKey((int) $item->product_id, $item->variant_id);
            $ordered[$key] = [
                'quantity_ordered' => (float) $item->quantity_ordered,
                'unit_cost' => (float) $item->unit_cost,
            ];
        }

        /** @var array<int|string, float> $received */
        $received = [];
        GoodsReceiptItem::query()
            ->whereHas('receipt', fn ($query) => $query->where('purchase_order_id', $order->id))
            ->get()
            ->each(function (GoodsReceiptItem $item) use (&$received): void {
                $key = $this->lineKey((int) $item->product_id, $item->variant_id);
                $received[$key] = ($received[$key] ?? 0.0) + (float) $item->quantity_received;
            });

        $quantityVariance = 0.0;
        $amountVariance = 0.0;
        $absoluteVariance = 0.0;
        $lines = [];

        foreach ($invoice->items as $item) {
            $key = $this->lineKey(
                $item->product_id === null ? 0 : (int) $item->product_id,
                $item->product_id === null ? null : $item->purchaseOrderItem?->variant_id,
            );

            $orderedQuantity = $ordered[$key]['quantity_ordered'] ?? 0.0;
            $unitCost = $ordered[$key]['unit_cost'] ?? (float) $item->unit_cost;
            $receivedQuantity = $received[$key] ?? 0.0;
            $billedQuantity = (float) $item->quantity;
            $expectedAmount = round($receivedQuantity * $unitCost, 4);
            $billedAmount = (float) $item->line_total;
            $lineVariance = round($billedAmount - $expectedAmount, 4);

            $quantityVariance += $billedQuantity - $receivedQuantity;
            $amountVariance += $lineVariance;
            $absoluteVariance += abs($lineVariance);

            $lines[] = [
                'product_id' => $item->product_id === null ? 0 : (int) $item->product_id,
                'variant_id' => $item->product_id === null ? null : $item->purchaseOrderItem?->variant_id,
                'ordered_quantity' => $orderedQuantity,
                'received_quantity' => $receivedQuantity,
                'billed_quantity' => $billedQuantity,
                'quantity_variance' => round($billedQuantity - $receivedQuantity, 6),
                'expected_amount' => $expectedAmount,
                'billed_amount' => $billedAmount,
                'amount_variance' => $lineVariance,
            ];
        }

        return [
            'quantity_variance' => round($quantityVariance, 6),
            'amount_variance' => round($amountVariance, 4),
            'absolute_variance' => round($absoluteVariance, 4),
            'lines' => $lines,
        ];
    }

    public function match(SupplierInvoice $invoice): SupplierInvoice
    {
        $variance = $this->variance($invoice);
        $matched = $variance['absolute_variance'] <= self::TOLERANCE;

        DB::transaction(function () use ($invoice, $variance, $matched): void {
            $invoice->match_status = $matched ? 'MATCHED' : 'VARIANCE';
            $invoice->variance_amount = $variance['amount_variance'];
            $invoice->save();

            DB::afterCommit(function () use ($invoice, $matched): void {
                event($matched
                    ? new ThreeWayMatched($invoice)
                    : new ThreeWayMatchVarianceDetected($invoice));
            });
        });

        return $invoice;
    }

    public function bypass(
        SupplierInvoice $invoice,
        ?int $membershipId = null,
        ?string $reason = null,
    ): SupplierInvoice {
        $variance = $this->variance($invoice);

        DB::transaction(function () use ($invoice, $variance, $membershipId, $reason): void {
            $invoice->match_status = 'BYPASSED';
            $invoice->variance_amount = $variance['amount_variance'];

            $detail = trim(($reason ?? '').($membershipId !== null ? " (membership {$membershipId})" : ''));
            if ($detail !== '') {
                $invoice->notes = trim(($invoice->notes ?? '')."\nMatch bypassed: {$detail}");
            }

            $invoice->save();

            DB::afterCommit(function () use ($invoice): void {
                event(new ThreeWayMatchBypassed($invoice));
            });
        });

        return $invoice;
    }

    private function lineKey(int $productId, mixed $variantId): int|string
    {
        return $variantId === null ? $productId : "{$productId}:{$variantId}";
    }

    private function resolveOrder(SupplierInvoice $invoice): PurchaseOrder
    {
        $orderId = $invoice->purchase_order_id;

        if ($orderId === null && $invoice->goods_receipt_id !== null) {
            $orderId = $invoice->receipt?->purchase_order_id;
        }

        if ($orderId === null) {
            throw new ValidationFailedException('A supplier invoice must reference a purchase order to be matched.');
        }

        /** @var PurchaseOrder $order */
        $order = PurchaseOrder::query()->findOrFail($orderId);

        return $order;
    }
}
