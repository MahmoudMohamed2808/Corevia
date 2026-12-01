<?php

namespace App\Services\Inventory;

use App\Enums\MovementType;
use App\Events\StockTransferApproved;
use App\Events\StockTransferCancelled;
use App\Events\StockTransferCreated;
use App\Events\StockTransferReceived;
use App\Events\StockTransferShipped;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class TransferService
{
    public function __construct(
        protected StockService $stock,
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{
     *     from_warehouse_id: int,
     *     to_warehouse_id: int,
     *     items: array<int, array{
     *         product_id: int,
     *         variant_id?: int|null,
     *         quantity_requested: float,
     *         unit_cost?: float
     *     }>,
     *     requested_by_membership_id?: int|null,
     *     notes?: string|null
     * }  $data
     */
    public function create(array $data): StockTransfer
    {
        $fromWarehouseId = (int) $data['from_warehouse_id'];
        $toWarehouseId = (int) $data['to_warehouse_id'];

        if ($fromWarehouseId === $toWarehouseId) {
            throw new ValidationFailedException('A transfer requires two different warehouses.');
        }

        if ($data['items'] === []) {
            throw new ValidationFailedException('A transfer requires at least one item.');
        }

        /** @var StockTransfer $transfer */
        $transfer = DB::transaction(function () use ($data, $fromWarehouseId, $toWarehouseId): StockTransfer {
            $now = $this->clock->now();

            /** @var StockTransfer $transfer */
            $transfer = StockTransfer::query()->create([
                'from_warehouse_id' => $fromWarehouseId,
                'to_warehouse_id' => $toWarehouseId,
                'status' => 'DRAFT',
                'requested_by_membership_id' => $data['requested_by_membership_id'] ?? null,
                'requested_at' => $now,
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                StockTransferItem::query()->create([
                    'stock_transfer_id' => $transfer->id,
                    'product_id' => (int) $item['product_id'],
                    'variant_id' => $item['variant_id'] ?? null,
                    'quantity_requested' => (float) $item['quantity_requested'],
                    'quantity_shipped' => 0,
                    'quantity_received' => 0,
                    'unit_cost' => (float) ($item['unit_cost'] ?? 0),
                ]);
            }

            DB::afterCommit(function () use ($transfer): void {
                event(new StockTransferCreated($transfer));
            });

            return $transfer;
        });

        return $transfer;
    }

    public function approve(StockTransfer $transfer, ?int $membershipId = null): StockTransfer
    {
        $this->assertStatus($transfer, ['DRAFT'], 'approve');

        DB::transaction(function () use ($transfer, $membershipId): void {
            $transfer->status = 'APPROVED';
            $transfer->approved_at = $this->clock->now();
            $transfer->approved_by_membership_id = $membershipId;
            $transfer->save();

            DB::afterCommit(function () use ($transfer): void {
                event(new StockTransferApproved($transfer));
            });
        });

        return $transfer;
    }

    public function ship(StockTransfer $transfer, ?int $membershipId = null): StockTransfer
    {
        $this->assertStatus($transfer, ['APPROVED'], 'ship');

        DB::transaction(function () use ($transfer, $membershipId): void {
            foreach ($transfer->items as $item) {
                $shippedQuantity = (float) $item->quantity_requested;

                if ($shippedQuantity <= 0) {
                    continue;
                }

                $this->stock->post([
                    'warehouse_id' => (int) $transfer->from_warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'variant_id' => $item->variant_id === null ? null : (int) $item->variant_id,
                    'movement_type' => MovementType::TransferOut,
                    'quantity' => -$shippedQuantity,
                    'unit_cost' => (float) $item->unit_cost,
                    'reference_type' => 'transfer',
                    'reference_public_id' => $transfer->public_id,
                    'stock_transfer_id' => $transfer->id,
                    'created_by_membership_id' => $membershipId,
                    'notes' => "Transfer {$transfer->transfer_number} shipped.",
                ]);

                $item->quantity_shipped = $shippedQuantity;
                $item->save();
            }

            $transfer->status = 'SHIPPED';
            $transfer->save();

            DB::afterCommit(function () use ($transfer): void {
                event(new StockTransferShipped($transfer));
            });
        });

        return $transfer;
    }

    public function receive(StockTransfer $transfer, ?int $membershipId = null): StockTransfer
    {
        $this->assertStatus($transfer, ['SHIPPED'], 'receive');

        DB::transaction(function () use ($transfer, $membershipId): void {
            foreach ($transfer->items as $item) {
                $receivedQuantity = (float) $item->quantity_shipped;

                if ($receivedQuantity <= 0) {
                    continue;
                }

                $this->stock->post([
                    'warehouse_id' => (int) $transfer->to_warehouse_id,
                    'product_id' => (int) $item->product_id,
                    'variant_id' => $item->variant_id === null ? null : (int) $item->variant_id,
                    'movement_type' => MovementType::TransferIn,
                    'quantity' => $receivedQuantity,
                    'unit_cost' => (float) $item->unit_cost,
                    'reference_type' => 'transfer',
                    'reference_public_id' => $transfer->public_id,
                    'stock_transfer_id' => $transfer->id,
                    'created_by_membership_id' => $membershipId,
                    'notes' => "Transfer {$transfer->transfer_number} received.",
                ]);

                $item->quantity_received = $receivedQuantity;
                $item->save();
            }

            $transfer->status = 'COMPLETED';
            $transfer->completed_at = $this->clock->now();
            $transfer->save();

            DB::afterCommit(function () use ($transfer): void {
                event(new StockTransferReceived($transfer));
            });
        });

        return $transfer;
    }

    public function cancel(StockTransfer $transfer): StockTransfer
    {
        $this->assertStatus($transfer, ['DRAFT', 'APPROVED'], 'cancel');

        DB::transaction(function () use ($transfer): void {
            $transfer->status = 'CANCELLED';
            $transfer->save();

            DB::afterCommit(function () use ($transfer): void {
                event(new StockTransferCancelled($transfer));
            });
        });

        return $transfer;
    }

    /**
     * @param  array<int, string>  $allowed
     */
    private function assertStatus(StockTransfer $transfer, array $allowed, string $action): void
    {
        if (! in_array((string) $transfer->status, $allowed, true)) {
            throw new InvalidTransitionException(
                "Cannot {$action} a transfer in status {$transfer->status}.",
            );
        }
    }
}
