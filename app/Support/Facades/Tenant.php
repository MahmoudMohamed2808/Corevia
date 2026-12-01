<?php

namespace App\Support\Facades;

use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\Facade;

/**
 * @method static int|null id()
 * @method static \App\Models\Tenant|null get()
 * @method static \Illuminate\Support\Collection<int, int> branchIds()
 * @method static bool canAccessBranch(int $branchId)
 * @method static mixed runFor(\App\Models\Tenant $tenant, \Closure $callback)
 *
 * @see TenantManager
 */
class Tenant extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TenantManager::class;
    }
}
