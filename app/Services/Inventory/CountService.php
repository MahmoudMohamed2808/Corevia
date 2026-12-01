<?php

namespace App\Services\Inventory;

use App\Events\StockCountPosted;
use App\Events\StockCountRecorded;
use App\Events\StockCountStarted;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\StockAdjustment;
use App\Models\StockCount;
use App\Models\StockCountItem;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class CountService
{
    public function __construct(
        protected StockService $stock,
        protected AdjustmentService $adjustments,
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{warehouse_id: int, scope?: string, notes?: string|null}  $data
     */
    public function start(array $data): StockCount
    {
        /** @var StockCount $count */
        $count = DB::transaction(function () use ($data): StockCount {
            /** @var StockCount $count */
            $count = StockCount::query()->create([
                'warehouse_id' => (int) $data['warehouse_id'],
                'scope' => $data['scope'] ?? 'FULL',
                'status' => 'COUNTING',
                'started_at' => $this->clock->now(),
                'notes' => $data['notes'] ?? null,
            ]);

            DB::afterCommit(function () use ($count): void {
                event(new StockCountStarted($count));
            });

            return $count;
        });

        return $count;
    }

    /**
     * @param  array<int, array{
     *     product_id: int,
     *     variant_id?: int|null,
     *     location_id?: int|null,
     *     counted_quantity: float,
     *     expected_quantity?: float|null,
     *     unit_cost?: float,
     *     notes?: string|null
     * }>  $items
     */
    public function record(StockCount $count, array $items): StockCount
    {
        if ($count->status !== 'COUNTING') {
            throw new InvalidTransitionException("Cannot record items on a count in status {$count->status}.");
        }

        DB::transaction(function () use ($count, $items): void {
            foreach ($items as $item) {
                $variantId = $item['variant_id'] ?? null;
                $locationId = $item['location_id'] ?? null;
                $expectedQuantity = $item['expected_quantity'] ?? null;

                if ($expectedQuantity === null) {
                    $balance = $this->stock->balanceFor(
                        (int) $count->warehouse_id,
                        (int) $item['product_id'],
                        $locationId === null ? null : (int) $locationId,
                        $variantId === null ? null : (int) $variantId,
                    );
                    $expectedQuantity = (float) $balance->quantity;
                }

                $countedQuantity = (float) $item['counted_quantity'];

                StockCountItem::query()->updateOrCreate(
                    [
                        'stock_count_id' => $count->id,
                        'product_id' => (int) $item['product_id'],
                        'variant_id' => $variantId,
                        'location_id' => $locationId,
                    ],
                    [
                        'expected_quantity' => (float) $expectedQuantity,
                        'counted_quantity' => $countedQuantity,
                        'variance_quantity' => round($countedQuantity - (float) $expectedQuantity, 6),
                        'unit_cost' => (float) ($item['unit_cost'] ?? 0),
                        'notes' => $item['notes'] ?? null,
                    ],
                );
            }

            DB::afterCommit(function () use ($count): void {
                event(new StockCountRecorded($count));
            });
        });

        return $count;
    }

    public function post(StockCount $count, ?int $membershipId = null): StockAdjustment
    {
        if ($count->status !== 'COUNTING') {
            throw new InvalidTransitionException("Cannot post a count in status {$count->status}.");
        }

        /** @var StockAdjustment $adjustment */
        $adjustment = DB::transaction(function () use ($count, $membershipId): StockAdjustment {
            $adjustmentItems = [];

            foreach ($count->items as $item) {
                $variance = (float) $item->variance_quantity;

                if ($variance === 0.0) {
                    continue;
                }

                $adjustmentItems[] = [
                    'product_id' => (int) $item->product_id,
                    'variant_id' => $item->variant_id === null ? null : (int) $item->variant_id,
                    'quantity_delta' => $variance,
                    'unit_cost' => (float) $item->unit_cost,
                    'reason' => $item->notes ?? "Count {$count->count_number} variance.",
                ];
            }

            $adjustment = $this->adjustments->create([
                'warehouse_id' => (int) $count->warehouse_id,
                'reason_code' => 'COUNT_CORRECTION',
                'items' => $adjustmentItems,
                'created_by_membership_id' => $membershipId,
                'notes' => "Created from stock count {$count->count_number}.",
            ]);

            $adjustment = $this->adjustments->post($adjustment, $membershipId);

            $count->status = 'POSTED';
            $count->completed_at = $this->clock->now();
            $count->posted_by_membership_id = $membershipId;
            $count->save();

            DB::afterCommit(function () use ($count, $adjustment): void {
                event(new StockCountPosted($count, $adjustment));
            });

            return $adjustment;
        });

        return $adjustment;
    }
}
