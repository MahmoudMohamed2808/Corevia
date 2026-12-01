<?php

namespace App\Services\Inventory;

use App\Models\StockBalance;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;

/**
 * V1 valuation: the cost carried on stock movements is authoritative. No
 * valuation layers exist yet, so the moving average is derived from inbound
 * movement costs and falls back to the latest movement cost.
 */
class CostingService
{
    public function __construct(
        protected StockService $stock,
    ) {}

    public function unitCost(int $productId, ?int $variantId = null, ?int $warehouseId = null): float
    {
        $movement = $this->movementsQuery($productId, $variantId, $warehouseId)
            ->where('quantity', '>', 0)
            ->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->first();

        return $movement === null ? 0.0 : (float) $movement->unit_cost;
    }

    public function totalCost(int $productId, ?int $variantId = null, ?int $warehouseId = null): float
    {
        if ($warehouseId !== null) {
            $balance = $this->stock->balanceFor($warehouseId, $productId, null, $variantId);

            return round((float) $balance->quantity * $this->unitCost($productId, $variantId, $warehouseId), 4);
        }

        $quantity = (float) StockBalance::query()
            ->where('product_id', $productId)
            ->where('variant_id', $variantId)
            ->sum('quantity');

        return round($quantity * $this->unitCost($productId, $variantId), 4);
    }

    public function movingAverage(int $productId, ?int $variantId = null, ?int $warehouseId = null): float
    {
        $totals = $this->movementsQuery($productId, $variantId, $warehouseId)
            ->where('quantity', '>', 0)
            ->selectRaw('SUM(total_cost) as cost, SUM(quantity) as quantity')
            ->first();

        $quantity = (float) ($totals?->quantity ?? 0);

        if ($quantity <= 0) {
            return $this->unitCost($productId, $variantId, $warehouseId);
        }

        return round((float) ($totals?->cost ?? 0) / $quantity, 4);
    }

    /**
     * @return Builder<StockMovement>
     */
    private function movementsQuery(int $productId, ?int $variantId, ?int $warehouseId)
    {
        return StockMovement::query()
            ->where('product_id', $productId)
            ->when($variantId !== null, fn ($query) => $query->where('variant_id', $variantId))
            ->when($warehouseId !== null, fn ($query) => $query->where('warehouse_id', $warehouseId));
    }
}
