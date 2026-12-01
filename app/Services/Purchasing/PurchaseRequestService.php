<?php

namespace App\Services\Purchasing;

use App\Enums\PurchaseStatus;
use App\Events\PurchaseRequestApproved;
use App\Events\PurchaseRequestConverted;
use App\Events\PurchaseRequestRejected;
use App\Events\PurchaseRequestSubmitted;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\Supplier;
use App\Services\Support\ClockService;
use Closure;
use Illuminate\Support\Facades\DB;

class PurchaseRequestService
{
    public function __construct(
        protected PurchaseOrderService $orders,
        protected ClockService $clock,
    ) {}

    public function submit(PurchaseRequest $request): PurchaseRequest
    {
        $this->transition($request, PurchaseStatus::Submitted, function () use ($request): void {
            event(new PurchaseRequestSubmitted($request));
        });

        return $request;
    }

    public function approve(PurchaseRequest $request, ?int $membershipId = null): PurchaseRequest
    {
        $this->transition($request, PurchaseStatus::Approved, function () use ($request): void {
            event(new PurchaseRequestApproved($request));
        }, function () use ($request, $membershipId): void {
            $request->approved_by_membership_id = $membershipId;
            $request->approved_at = $this->clock->now();
        });

        return $request;
    }

    public function reject(PurchaseRequest $request, string $reason): PurchaseRequest
    {
        $this->transition($request, PurchaseStatus::Rejected, function () use ($request): void {
            event(new PurchaseRequestRejected($request));
        }, function () use ($request, $reason): void {
            $request->rejection_reason = $reason;
        });

        return $request;
    }

    public function convertToOrder(
        PurchaseRequest $request,
        ?int $supplierId = null,
        ?int $currencyId = null,
    ): PurchaseOrder {
        if ($request->status !== PurchaseStatus::Approved) {
            throw new InvalidTransitionException(
                'Only an approved purchase request can be converted into an order.',
            );
        }

        /** @var PurchaseOrder $order */
        $order = DB::transaction(function () use ($request, $supplierId, $currencyId): PurchaseOrder {
            $items = $request->items;

            if ($items->isEmpty()) {
                throw new ValidationFailedException('A purchase request without items cannot be converted.');
            }

            $supplierId ??= $items->pluck('supplier_id')->filter()->first();
            $supplierId = $supplierId === null ? null : (int) $supplierId;

            if ($supplierId === null) {
                throw new ValidationFailedException('A supplier is required to convert a purchase request.');
            }

            $supplier = Supplier::query()->findOrFail($supplierId);
            $currencyId ??= $supplier->currency_id;

            if ($currencyId === null) {
                throw new ValidationFailedException('The selected supplier has no currency configured.');
            }

            if ($request->warehouse_id === null) {
                throw new ValidationFailedException('The purchase request has no destination warehouse.');
            }

            $orderItems = $items->map(fn ($item): array => [
                'product_id' => (int) $item->product_id,
                'variant_id' => $item->variant_id === null ? null : (int) $item->variant_id,
                'quantity_ordered' => (float) $item->quantity,
                'unit_cost' => (float) $item->estimated_unit_price,
            ])->all();

            $order = $this->orders->create([
                'supplier_id' => $supplierId,
                'branch_id' => (int) $request->branch_id,
                'warehouse_id' => (int) $request->warehouse_id,
                'currency_id' => (int) $currencyId,
                'purchase_request_id' => $request->id,
                'expected_date' => $request->needed_by,
                'notes' => $request->notes,
                'items' => $orderItems,
            ]);

            $request->status = PurchaseStatus::Converted;
            $request->save();

            DB::afterCommit(function () use ($request, $order): void {
                event(new PurchaseRequestConverted($request, $order));
            });

            return $order;
        });

        return $order;
    }

    /**
     * @param  null|Closure(): void  $onCommitted
     * @param  null|Closure(): void  $beforeSave
     */
    private function transition(
        PurchaseRequest $request,
        PurchaseStatus $to,
        ?Closure $onCommitted = null,
        ?Closure $beforeSave = null,
    ): void {
        DB::transaction(function () use ($request, $to, $onCommitted, $beforeSave): void {
            if (! $request->canTransitionTo($to)) {
                throw new InvalidTransitionException(
                    "Cannot transition a purchase request from {$request->status->value} to {$to->value}.",
                );
            }

            if ($beforeSave !== null) {
                $beforeSave();
            }

            $request->status = $to;
            $request->save();

            if ($onCommitted !== null) {
                DB::afterCommit($onCommitted);
            }
        });
    }
}
