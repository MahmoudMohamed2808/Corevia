<?php

namespace App\Services\Asset;

use App\Enums\Priority;
use App\Enums\WorkOrderType;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Asset;
use App\Models\AssetWarranty;
use App\Models\WorkOrder;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Services\WorkOrder\WorkOrderService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Answers warranty coverage questions and opens warranty work orders.
 */
class WarrantyService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected WorkOrderService $workOrders,
    ) {}

    public function activeFor(Asset $asset, ?CarbonImmutable $date = null): ?AssetWarranty
    {
        $date ??= $this->clock->today();

        return AssetWarranty::query()
            ->where('asset_id', $asset->id)
            ->where('starts_at', '<=', $date)
            ->where('ends_at', '>=', $date)
            ->orderByDesc('ends_at')
            ->first();
    }

    /**
     * @return Collection<int, AssetWarranty>
     */
    public function expiringSoon(int $days = 30): Collection
    {
        $today = $this->clock->today();

        return AssetWarranty::query()
            ->where('status', 'ACTIVE')
            ->where('ends_at', '>=', $today)
            ->where('ends_at', '<=', $today->addDays(max(0, $days)))
            ->orderBy('ends_at')
            ->get();
    }

    /**
     * @param  array{
     *     branch_id?: int,
     *     customer_site_id?: int|null,
     *     description?: string|null,
     *     priority?: Priority|string
     * }  $data
     */
    public function claim(AssetWarranty $warranty, array $data = []): WorkOrder
    {
        $today = $this->clock->today();
        $active = $this->activeFor($warranty->asset()->firstOrFail(), $today);

        if ($active === null || $active->id !== $warranty->id) {
            throw new ValidationFailedException('The warranty is not active and cannot be claimed.');
        }

        return DB::transaction(function () use ($warranty, $data): WorkOrder {
            $asset = $warranty->asset()->firstOrFail();
            $siteId = $data['customer_site_id'] ?? $asset->customer_site_id;
            $branchId = $data['branch_id']
                ?? ($siteId !== null ? $asset->site()->value('branch_id') : null)
                ?? $this->tenants->branchIds()->first();

            if ($branchId === null) {
                throw new ValidationFailedException('A branch is required to open a warranty work order.');
            }

            return $this->workOrders->create([
                'customer_id' => $asset->customer_id,
                'customer_site_id' => $siteId,
                'asset_id' => $asset->id,
                'branch_id' => $branchId,
                'work_type' => WorkOrderType::Warranty,
                'priority' => $data['priority'] ?? Priority::Normal,
                'is_warranty' => true,
                'description' => $data['description'] ?? 'Warranty claim for '.$asset->name,
            ]);
        });
    }
}
