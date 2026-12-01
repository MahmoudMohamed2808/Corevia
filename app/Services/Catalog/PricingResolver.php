<?php

namespace App\Services\Catalog;

use App\Data\PriceResolutionData;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Service;
use App\Models\ServiceAreaBranch;
use App\Models\ServicePrice;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Picks the effective price for a service with the precedence:
 * customer → service area → branch → service base price.
 */
class PricingResolver
{
    public function __construct(protected ClockService $clock) {}

    public function resolve(
        Service $service,
        ?Customer $customer,
        ?Branch $branch,
        CarbonImmutable|string|null $date = null,
    ): PriceResolutionData {
        $day = $this->resolveDate($date);
        $dateString = $day->toDateString();

        /** @var Collection<int, ServicePrice> $prices */
        $prices = ServicePrice::query()
            ->where('service_id', $service->id)
            ->where('is_active', true)
            ->where('effective_from', '<=', $dateString)
            ->where(function (Builder $query) use ($dateString): void {
                $query->whereNull('effective_until')->orWhere('effective_until', '>=', $dateString);
            })
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->get();

        $candidates = $prices->map(fn (ServicePrice $price): array => [
            'id' => $price->id,
            'scope' => $this->scopeOf($price),
            'price' => (string) $price->price,
            'effective_from' => $price->effective_from->toDateString(),
            'effective_until' => $price->effective_until?->toDateString(),
        ])->all();

        if ($customer !== null) {
            $match = $prices->first(
                fn (ServicePrice $price): bool => $price->customer_id === $customer->id
                    && ($price->branch_id === null || ($branch !== null && $price->branch_id === $branch->id)),
            );

            if ($match !== null) {
                return new PriceResolutionData(
                    (string) $match->price,
                    'customer',
                    $match->id,
                    true,
                    "Customer-specific price #{$match->id} matched for {$dateString}.",
                    $day,
                    $candidates,
                );
            }
        }

        if ($branch !== null) {
            $areaIds = ServiceAreaBranch::query()
                ->where('branch_id', $branch->id)
                ->pluck('service_area_id')
                ->all();

            $match = $prices->first(
                fn (ServicePrice $price): bool => $price->customer_id === null
                    && $price->service_area_id !== null
                    && in_array($price->service_area_id, $areaIds, true),
            );

            if ($match !== null) {
                return new PriceResolutionData(
                    (string) $match->price,
                    'area',
                    $match->id,
                    true,
                    "Service-area price #{$match->id} matched for branch {$branch->id} on {$dateString}.",
                    $day,
                    $candidates,
                );
            }

            $match = $prices->first(
                fn (ServicePrice $price): bool => $price->customer_id === null
                    && $price->service_area_id === null
                    && $price->branch_id === $branch->id,
            );

            if ($match !== null) {
                return new PriceResolutionData(
                    (string) $match->price,
                    'branch',
                    $match->id,
                    true,
                    "Branch-specific price #{$match->id} matched for branch {$branch->id} on {$dateString}.",
                    $day,
                    $candidates,
                );
            }
        }

        return new PriceResolutionData(
            (string) $service->base_price,
            'base',
            null,
            false,
            "No scoped service price matched on {$dateString}; using the service base price.",
            $day,
            $candidates,
        );
    }

    /**
     * Returns the same resolution object with a human-readable reason, so the
     * caller can display why a price was chosen instead of only its amount.
     */
    public function explain(
        Service $service,
        ?Customer $customer,
        ?Branch $branch,
        CarbonImmutable|string|null $date = null,
    ): PriceResolutionData {
        return $this->resolve($service, $customer, $branch, $date);
    }

    private function resolveDate(CarbonImmutable|string|null $date): CarbonImmutable
    {
        if ($date instanceof CarbonImmutable) {
            return $date;
        }

        return $date === null ? $this->clock->today() : CarbonImmutable::parse($date);
    }

    private function scopeOf(ServicePrice $price): string
    {
        if ($price->customer_id !== null) {
            return 'customer';
        }

        if ($price->service_area_id !== null) {
            return 'area';
        }

        return $price->branch_id !== null ? 'branch' : 'generic';
    }
}
