<?php

namespace App\Services\Organization;

use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public function get(string $key): mixed
    {
        $tenantId = app(TenantManager::class)->tenantId();

        if ($tenantId === null) {
            return null;
        }

        return Cache::remember("tenant:{$tenantId}:settings", now()->addMinutes(30), function () use ($tenantId): TenantSetting {
            /** @var TenantSetting $settings */
            $settings = TenantSetting::query()->where('tenant_id', $tenantId)->firstOrFail();

            return $settings;
        })->getAttribute($key);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function update(array $values): TenantSetting
    {
        $tenantId = app(TenantManager::class)->tenantId();

        /** @var TenantSetting $settings */
        $settings = TenantSetting::query()->where('tenant_id', $tenantId)->firstOrFail();

        $allowed = [
            'default_currency_id', 'timezone', 'locale', 'date_format', 'booking_mode',
            'financial_year_start_month', 'allow_multi_currency', 'settings',
        ];

        foreach ($values as $key => $value) {
            if (! in_array($key, $allowed, true)) {
                continue;
            }

            $settings->{$key} = $value;
        }

        $settings->save();
        $this->flush($tenantId);

        return $settings;
    }

    public function bookingMode(): string
    {
        return (string) ($this->get('booking_mode') ?? 'APPROVAL');
    }

    public function timezone(): string
    {
        return (string) ($this->get('timezone') ?? 'Africa/Cairo');
    }

    public function currencyId(): int
    {
        return (int) $this->get('default_currency_id');
    }

    public function flush(?int $tenantId = null): void
    {
        Cache::forget('tenant:'.($tenantId ?? app(TenantManager::class)->tenantId()).':settings');
    }

    public function forTenant(Tenant $tenant): ?TenantSetting
    {
        return TenantSetting::query()->where('tenant_id', $tenant->id)->first();
    }
}
