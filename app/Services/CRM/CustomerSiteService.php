<?php

namespace App\Services\CRM;

use App\Data\GeocodeData;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Customer;
use App\Models\CustomerSite;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerSiteService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{name: string, branch_id?: int|null, contact_name?: string|null, contact_phone?: string|null, country_id?: int|null, city?: string|null, area?: string|null, address?: string|null, building?: string|null, floor?: string|null, apartment?: string|null, latitude?: float|null, longitude?: float|null, access_notes?: string|null, is_primary?: bool}  $attributes
     */
    public function create(Customer $customer, array $attributes): CustomerSite
    {
        $latitude = $attributes['latitude'] ?? null;
        $longitude = $attributes['longitude'] ?? null;

        if (($latitude === null) !== ($longitude === null)) {
            throw new ValidationFailedException('Latitude and longitude must be supplied together.');
        }

        $this->assertCoordinates($latitude, $longitude);

        return DB::transaction(function () use ($customer, $attributes, $latitude, $longitude): CustomerSite {
            if (($attributes['is_primary'] ?? false) === true) {
                $customer->sites()->where('is_primary', true)->update(['is_primary' => false]);
            }

            /** @var CustomerSite $site */
            $site = CustomerSite::query()->create([
                'public_id' => (string) Str::ulid(),
                'customer_id' => $customer->id,
                'branch_id' => $attributes['branch_id'] ?? null,
                'name' => $attributes['name'],
                'contact_name' => $attributes['contact_name'] ?? null,
                'contact_phone' => $attributes['contact_phone'] ?? null,
                'country_id' => $attributes['country_id'] ?? null,
                'city' => $attributes['city'] ?? null,
                'area' => $attributes['area'] ?? null,
                'address' => $attributes['address'] ?? null,
                'building' => $attributes['building'] ?? null,
                'floor' => $attributes['floor'] ?? null,
                'apartment' => $attributes['apartment'] ?? null,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'access_notes' => $attributes['access_notes'] ?? null,
                'is_primary' => $attributes['is_primary'] ?? false,
                'is_active' => true,
                'created_at' => $this->clock->now(),
            ]);

            return $site;
        });
    }

    /**
     * The customer's primary active site, falling back to the first active
     * site when no site was explicitly marked primary.
     */
    public function primary(Customer $customer): ?CustomerSite
    {
        return $customer->sites()
            ->where('is_active', true)
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->first();
    }

    /**
     * Applies geocoded coordinates only when the site has none. Coordinates
     * are supplied by the integration layer; this service never performs HTTP.
     */
    public function geocodeIfMissing(CustomerSite $site, ?GeocodeData $coordinates = null): CustomerSite
    {
        if ($site->latitude !== null && $site->longitude !== null) {
            return $site;
        }

        if ($coordinates === null) {
            return $site;
        }

        $this->assertCoordinates($coordinates->latitude, $coordinates->longitude);

        return DB::transaction(function () use ($site, $coordinates): CustomerSite {
            $site->update([
                'latitude' => $coordinates->latitude,
                'longitude' => $coordinates->longitude,
            ]);

            return $site->refresh();
        });
    }

    private function assertCoordinates(?float $latitude, ?float $longitude): void
    {
        if ($latitude === null || $longitude === null) {
            return;
        }

        if ($latitude < -90.0 || $latitude > 90.0 || $longitude < -180.0 || $longitude > 180.0) {
            throw new ValidationFailedException('Site coordinates are outside the valid latitude/longitude range.');
        }
    }
}
