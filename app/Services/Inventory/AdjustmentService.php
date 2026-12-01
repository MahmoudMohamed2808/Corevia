<?php

namespace App\Services\Inventory;

use App\Enums\MovementType;
use App\Events\StockAdjustmentCancelled;
use App\Events\StockAdjustmentCreated;
use App\Events\StockAdjustmentPosted;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\StockAdjustment;
use App\Models\StockAdjustmentItem;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class AdjustmentService
{
    public function __construct(
        protected StockService $stock,
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{
     *     warehouse_id: int,
     *     reason_code: string,
     *     items: array<int, array{
     *         product_id: int,
     *         variant_id?: int|null,
     *         quantity_delta: float,
     *         unit_cost?: float,
     *         reason?: string|null
     *     }>,
     *     created_by_membership_id?: int|null,
     *     notes?: string|null
     * }  $data
     */
    public function create(array $data): StockAdjustment
    {
        /** @var StockAdjustment $adjustment */
        $adjustment = DB::transaction(function () use ($data): StockAdjustment {
            /** @var StockAdjustment $adjustment */
            $adjustment = StockAdjustment::query()->create([
                'warehouse_id' => (int) $data['warehouse_id'],
                'reason_code' => (string) $data['reason_code'],
                'status' => 'DRAFT',
                'notes' => $data['notes'] ?? null,
                'created_by_membership_id' => $data['created_by_membership_id'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                StockAdjustmentItem::query()->create([
                    'stock_adjustment_id' => $adjustment->id,
                    'product_id' => (int) $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity_delta' => (float) $item['quantity_delta'],
                    'unit_cost' => (float) ($item['unit_cost'] ?? 0),
                    'reason' => $item['reason'] ?? null,
                ]);
            }

            DB::afterCommit(function () use ($adjustment): void {
                event(new StockAdjustmentCreated($adjustment));
            });

            return $adjustment;
        });

        return $adjustment;
    }

    public function post(StockAdjustment $adjustment, ?int $membershipId = null): StockAdjustment
    {
        if ($adjustment->status !== 'DRAFT') {
            throw new InvalidTransitionException("Cannot post an adjustment in status {$adjustment->status}.");
        }

        DB::transaction(function () use ($adjustment, $membershipId): void {
            foreach ($adjustment->items as $item) {
                $delta = (float) $item->quantity_delta;

                if ($delta === 0.0) {
                    continue;
                }

                $this->stock->post([
                    'warehouse_id' => (int) $adjustment->warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'variant_id' => $item->variant_id === null ? null : (int) $item->variant_id,
                    'movement_type' => MovementType::Adjustment,
                    'quantity' => $delta,
                    'unit_cost' => (float) $item->unit_cost,
                    'reference_type' => 'adjustment',
                    'reference_public_id' => $adjustment->public_id,
                    'stock_adjustment_id' => $adjustment->id,
                    'created_by_membership_id' => $membershipId,
                    'notes' => $item->reason ?? "Adjustment {$adjustment->adjustment_number}.",
                ]);
            }

            $adjustment->status = 'POSTED';
            $adjustment->posted_at = $this->clock->now();
            $adjustment->posted_by_membership_id = $membershipId;
            $adjustment->save();

            DB::afterCommit(function () use ($adjustment): void {
                event(new StockAdjustmentPosted($adjustment));
            });
        });

        return $adjustment;
    }

    public function cancel(StockAdjustment $adjustment): StockAdjustment
    {
        if ($adjustment->status !== 'DRAFT') {
            throw new InvalidTransitionException("Cannot cancel an adjustment in status {$adjustment->status}.");
        }

        DB::transaction(function () use ($adjustment): void {
            $adjustment->status = 'CANCELLED';
            $adjustment->save();

            DB::afterCommit(function () use ($adjustment): void {
                event(new StockAdjustmentCancelled($adjustment));
            });
        });

        return $adjustment;
    }
}
