<?php

namespace App\Services\Asset;

use App\Enums\AssetStatus;
use App\Enums\OwnershipType;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Asset;
use App\Models\AssetLifecycleEvent;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Services\Support\ClockService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Registers assets, records ownership changes and retires them, keeping an
 * append-only lifecycle history for every state change.
 */
class AssetService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{
     *     customer_id: int,
     *     asset_code: string,
     *     name?: string|null,
     *     customer_site_id?: int|null,
     *     asset_category_id?: int|null,
     *     asset_model_id?: int|null,
     *     serial_number?: string|null,
     *     ownership?: OwnershipType|string,
     *     location_note?: string|null,
     *     purchased_at?: CarbonInterface|string|null,
     *     installed_at?: CarbonInterface|string|null,
     *     purchase_cost?: float|int|string|null,
     *     warranty_starts_at?: CarbonInterface|string|null,
     *     warranty_ends_at?: CarbonInterface|string|null,
     *     expected_life_months?: int|null,
     *     notes?: string|null,
     *     created_by_membership_id?: int|null
     * }  $data
     */
    public function register(array $data): Asset
    {
        if (! isset($data['customer_id']) || trim((string) ($data['asset_code'] ?? '')) === '') {
            throw new ValidationFailedException('A customer and an asset code are required.');
        }

        return DB::transaction(function () use ($data): Asset {
            $asset = Asset::query()->create([
                'customer_id' => $data['customer_id'],
                'asset_code' => $data['asset_code'],
                'name' => $data['name'] ?? null,
                'customer_site_id' => $data['customer_site_id'] ?? null,
                'asset_category_id' => $data['asset_category_id'] ?? null,
                'asset_model_id' => $data['asset_model_id'] ?? null,
                'serial_number' => $data['serial_number'] ?? null,
                'ownership' => $data['ownership'] ?? OwnershipType::Customer,
                'status' => AssetStatus::Active,
                'location_note' => $data['location_note'] ?? null,
                'purchased_at' => $data['purchased_at'] ?? null,
                'installed_at' => $data['installed_at'] ?? null,
                'purchase_cost' => $data['purchase_cost'] ?? null,
                'warranty_starts_at' => $data['warranty_starts_at'] ?? null,
                'warranty_ends_at' => $data['warranty_ends_at'] ?? null,
                'expected_life_months' => $data['expected_life_months'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->recordEvent(
                $asset,
                'REGISTERED',
                toCustomerId: $asset->customer_id,
                toSiteId: $asset->customer_site_id,
                createdByMembershipId: $data['created_by_membership_id'] ?? null,
            );

            return $asset;
        });
    }

    public function transferOwnership(
        Asset $asset,
        Customer $toCustomer,
        ?CustomerSite $toSite = null,
        ?string $note = null,
    ): Asset {
        if ($asset->customer_id === $toCustomer->id
            && ($toSite === null || $asset->customer_site_id === $toSite->id)) {
            throw new ValidationFailedException('The asset is already owned by this customer at this site.');
        }

        return DB::transaction(function () use ($asset, $toCustomer, $toSite, $note): Asset {
            $this->recordEvent(
                $asset,
                'OWNERSHIP_TRANSFERRED',
                fromCustomerId: $asset->customer_id,
                toCustomerId: $toCustomer->id,
                fromSiteId: $asset->customer_site_id,
                toSiteId: $toSite?->id,
                notes: $note,
            );

            $asset->customer_id = $toCustomer->id;
            $asset->customer_site_id = $toSite?->id;
            $asset->save();

            return $asset;
        });
    }

    public function retire(Asset $asset, ?string $reason = null): Asset
    {
        if ($asset->status === AssetStatus::Retired) {
            throw new ValidationFailedException('The asset is already retired.');
        }

        return DB::transaction(function () use ($asset, $reason): Asset {
            // AssetStatus has no declared transitions; retirement is terminal.
            $asset->status = AssetStatus::Retired;
            $asset->save();

            $this->recordEvent($asset, 'RETIRED', notes: $reason);

            return $asset;
        });
    }

    /**
     * @return Collection<int, AssetLifecycleEvent>
     */
    public function history(Asset $asset): Collection
    {
        return AssetLifecycleEvent::query()
            ->where('asset_id', $asset->id)
            ->orderBy('occurred_at')
            ->orderBy('id')
            ->get();
    }

    private function recordEvent(
        Asset $asset,
        string $eventType,
        ?int $fromCustomerId = null,
        ?int $toCustomerId = null,
        ?int $fromSiteId = null,
        ?int $toSiteId = null,
        ?string $notes = null,
        ?int $createdByMembershipId = null,
    ): AssetLifecycleEvent {
        return AssetLifecycleEvent::query()->create([
            'asset_id' => $asset->id,
            'event_type' => $eventType,
            'occurred_at' => $this->clock->now(),
            'from_customer_id' => $fromCustomerId,
            'to_customer_id' => $toCustomerId,
            'from_site_id' => $fromSiteId,
            'to_site_id' => $toSiteId,
            'notes' => $notes,
            'created_by_membership_id' => $createdByMembershipId,
        ]);
    }
}
