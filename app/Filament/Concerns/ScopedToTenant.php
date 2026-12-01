<?php

namespace App\Filament\Concerns;

use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Builder;

/**
 * Defence-in-depth for Filament resources: the models already carry a tenant
 * global scope, but resources also constrain their own queries so a future
 * `withoutGlobalScopes()` call cannot silently expose another company.
 */
trait ScopedToTenant
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $tenantId = app(TenantManager::class)->tenantId();

        if ($tenantId === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->where(
            $query->getModel()->qualifyColumn('tenant_id'),
            $tenantId,
        );
    }
}
