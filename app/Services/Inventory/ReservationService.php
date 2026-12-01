<?php

namespace App\Services\Inventory;

use App\Enums\MovementType;
use App\Events\StockReservationConsumed;
use App\Events\StockReservationReleased;
use App\Events\StockReserved;
use App\Exceptions\Domain\InsufficientStockException;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReservationService
{
    public function __construct(
        protected StockService $stock,
        protected CostingService $costing,
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{
     *     work_order_id: int,
     *     warehouse_id: int,
     *     product_id: int,
     *     variant_id?: int|null,
     *     quantity: float,
     *     expires_at?: CarbonImmutable|null,
     *     created_by_membership_id?: int|null
     * }  $data
     */
    public function reserve(array $data): StockReservation
    {
        $quantity = (float) $data['quantity'];

        if ($quantity <= 0) {
            throw new ValidationFailedException('A reservation quantity must be greater than zero.');
        }

        /** @var StockReservation $reservation */
        $reservation = DB::transaction(function () use ($data, $quantity): StockReservation {
            $variantId = $data['variant_id'] ?? null;
            $balance = $this->stock->balanceFor(
                (int) $data['warehouse_id'],
                (int) $data['product_id'],
                null,
                $variantId === null ? null : (int) $variantId,
            );

            $available = (float) $balance->quantity - (float) $balance->reserved_quantity;

            if ($available < $quantity) {
                throw new InsufficientStockException(
                    sprintf('Only %.6f units are available to reserve; %.6f requested.', $available, $quantity),
                );
            }

            $balance->reserved_quantity = (float) $balance->reserved_quantity + $quantity;
            $balance->save();

            /** @var StockReservation $reservation */
            $reservation = StockReservation::query()->create([
                'work_order_id' => (int) $data['work_order_id'],
                'warehouse_id' => (int) $data['warehouse_id'],
                'product_id' => (int) $data['product_id'],
                'variant_id' => $variantId,
                'quantity' => $quantity,
                'status' => 'RESERVED',
                'expires_at' => $data['expires_at'] ?? null,
                'created_by_membership_id' => $data['created_by_membership_id'] ?? null,
            ]);

            DB::afterCommit(function () use ($reservation): void {
                event(new StockReserved($reservation));
            });

            return $reservation;
        });

        return $reservation;
    }

    public function release(StockReservation $reservation): StockReservation
    {
        $this->assertReserved($reservation, 'release');

        DB::transaction(function () use ($reservation): void {
            $this->decreaseReservedQuantity($reservation);

            $reservation->status = 'RELEASED';
            $reservation->save();

            DB::afterCommit(function () use ($reservation): void {
                event(new StockReservationReleased($reservation));
            });
        });

        return $reservation;
    }

    public function consume(StockReservation $reservation, ?float $unitCost = null): StockMovement
    {
        $this->assertReserved($reservation, 'consume');

        /** @var StockMovement $movement */
        $movement = DB::transaction(function () use ($reservation, $unitCost): StockMovement {
            $variantId = $reservation->variant_id === null ? null : (int) $reservation->variant_id;

            $movement = $this->stock->post([
                'warehouse_id' => (int) $reservation->warehouse_id,
                'product_id' => (int) $reservation->product_id,
                'variant_id' => $variantId,
                'movement_type' => MovementType::WorkOrderConsumption,
                'quantity' => -(float) $reservation->quantity,
                'unit_cost' => $unitCost ?? $this->costing->unitCost(
                    (int) $reservation->product_id,
                    $variantId,
                    (int) $reservation->warehouse_id,
                ),
                'reference_type' => 'reservation',
                'reference_public_id' => $reservation->public_id ?? null,
                'work_order_id' => (int) $reservation->work_order_id,
                'occurred_at' => $this->clock->now(),
                'notes' => "Consumed reservation for work order {$reservation->work_order_id}.",
            ]);

            $this->decreaseReservedQuantity($reservation);

            $reservation->status = 'CONSUMED';
            $reservation->save();

            DB::afterCommit(function () use ($reservation, $movement): void {
                event(new StockReservationConsumed($reservation, $movement));
            });

            return $movement;
        });

        return $movement;
    }

    private function assertReserved(StockReservation $reservation, string $action): void
    {
        if ($reservation->status !== 'RESERVED') {
            throw new InvalidTransitionException(
                "Cannot {$action} a reservation in status {$reservation->status}.",
            );
        }
    }

    private function decreaseReservedQuantity(StockReservation $reservation): void
    {
        $variantId = $reservation->variant_id === null ? null : (int) $reservation->variant_id;
        $balance = $this->stock->balanceFor(
            (int) $reservation->warehouse_id,
            (int) $reservation->product_id,
            null,
            $variantId,
        );

        $balance->reserved_quantity = max(
            0.0,
            (float) $balance->reserved_quantity - (float) $reservation->quantity,
        );
        $balance->save();
    }
}
