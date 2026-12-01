<?php

namespace App\Services\Inventory;

use App\Enums\MovementType;
use App\Events\StockMovementPosted;
use App\Exceptions\Domain\InsufficientStockException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The single write path for stock. Every movement and its balance delta are
 * committed in one transaction so the ledger and the on-hand quantity cannot
 * drift apart.
 */
class StockService
{
    /** @var array<int, MovementType> */
    private const INFLOW_TYPES = [
        MovementType::Receipt,
        MovementType::TransferIn,
        MovementType::ReturnIn,
    ];

    /** @var array<int, MovementType> */
    private const OUTFLOW_TYPES = [
        MovementType::Issue,
        MovementType::TransferOut,
        MovementType::ReturnOut,
        MovementType::WorkOrderConsumption,
    ];

    public function __construct(
        protected ClockService $clock,
    ) {}

    /**
     * Record a movement and apply its signed quantity to the locked balance.
     *
     * @param  array{
     *     warehouse_id: int,
     *     product_id: int,
     *     movement_type: MovementType,
     *     quantity: float,
     *     unit_cost?: float,
     *     location_id?: int|null,
     *     variant_id?: int|null,
     *     reference_type?: string|null,
     *     reference_public_id?: string|null,
     *     work_order_id?: int|null,
     *     stock_transfer_id?: int|null,
     *     stock_adjustment_id?: int|null,
     *     occurred_at?: CarbonImmutable|null,
     *     notes?: string|null,
     *     created_by_membership_id?: int|null
     * }  $movement
     */
    public function post(array $movement): StockMovement
    {
        $type = $movement['movement_type'];
        $quantity = (float) $movement['quantity'];
        $unitCost = (float) ($movement['unit_cost'] ?? 0);

        $this->assertValidMovement($type, $quantity, $unitCost);

        $warehouseId = (int) $movement['warehouse_id'];
        $productId = (int) $movement['product_id'];
        $locationId = $movement['location_id'] ?? null;
        $variantId = $movement['variant_id'] ?? null;
        $occurredAt = $movement['occurred_at'] ?? $this->clock->now();

        /** @var StockMovement $stockMovement */
        $stockMovement = DB::transaction(function () use (
            $movement,
            $type,
            $quantity,
            $unitCost,
            $warehouseId,
            $productId,
            $locationId,
            $variantId,
            $occurredAt,
        ): StockMovement {
            $balance = $this->balanceFor($warehouseId, $productId, $locationId, $variantId);
            $newQuantity = (float) $balance->quantity + $quantity;

            if ($newQuantity < 0) {
                throw new InsufficientStockException(
                    sprintf(
                        'Insufficient stock for product %d in warehouse %d: available %.6f, requested %.6f.',
                        $productId,
                        $warehouseId,
                        (float) $balance->quantity,
                        $quantity,
                    ),
                );
            }

            /** @var StockMovement $stockMovement */
            $stockMovement = StockMovement::query()->create([
                'warehouse_id' => $warehouseId,
                'location_id' => $locationId,
                'product_id' => $productId,
                'variant_id' => $variantId,
                'movement_type' => $type,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => round(abs($quantity) * $unitCost, 4),
                'reference_type' => $movement['reference_type'] ?? null,
                'reference_public_id' => $movement['reference_public_id'] ?? null,
                'work_order_id' => $movement['work_order_id'] ?? null,
                'stock_transfer_id' => $movement['stock_transfer_id'] ?? null,
                'stock_adjustment_id' => $movement['stock_adjustment_id'] ?? null,
                'occurred_at' => $occurredAt,
                'notes' => $movement['notes'] ?? null,
                'created_by_membership_id' => $movement['created_by_membership_id'] ?? null,
            ]);

            $balance->quantity = $newQuantity;
            $balance->last_movement_at = $occurredAt;
            $balance->save();

            DB::afterCommit(function () use ($stockMovement): void {
                event(new StockMovementPosted($stockMovement));
            });

            return $stockMovement;
        });

        return $stockMovement;
    }

    /**
     * Return the (locked when called inside a transaction) balance row.
     */
    public function balanceFor(
        int $warehouseId,
        int $productId,
        ?int $locationId = null,
        ?int $variantId = null,
    ): StockBalance {
        /** @var StockBalance|null $balance */
        $balance = StockBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->where('location_id', $locationId)
            ->where('variant_id', $variantId)
            ->lockForUpdate()
            ->first();

        if ($balance !== null) {
            return $balance;
        }

        /** @var StockBalance $balance */
        $balance = StockBalance::query()->create([
            'warehouse_id' => $warehouseId,
            'location_id' => $locationId,
            'product_id' => $productId,
            'variant_id' => $variantId,
            'quantity' => 0,
            'reserved_quantity' => 0,
        ]);

        return $balance;
    }

    public function availableFor(
        int $warehouseId,
        int $productId,
        ?int $locationId = null,
        ?int $variantId = null,
    ): float {
        $balance = $this->balanceFor($warehouseId, $productId, $locationId, $variantId);

        return max(0.0, (float) $balance->quantity - (float) $balance->reserved_quantity);
    }

    private function assertValidMovement(MovementType $type, float $quantity, float $unitCost): void
    {
        if ($unitCost < 0) {
            throw new ValidationFailedException('Stock movement unit cost cannot be negative.');
        }

        if ($quantity === 0.0) {
            throw new ValidationFailedException('Stock movement quantity cannot be zero.');
        }

        if ($type === MovementType::Adjustment) {
            return;
        }

        if (in_array($type, self::INFLOW_TYPES, true) && $quantity < 0) {
            throw new ValidationFailedException("Movement type {$type->value} requires a positive quantity.");
        }

        if (in_array($type, self::OUTFLOW_TYPES, true) && $quantity > 0) {
            throw new ValidationFailedException("Movement type {$type->value} requires a negative quantity.");
        }
    }
}
