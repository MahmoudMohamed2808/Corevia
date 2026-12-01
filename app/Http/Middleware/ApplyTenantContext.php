<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Services\Support\TenantManager;
use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Connects Filament's current tenant to the domain-wide TenantManager so
 * models, policies, widgets and actions all share one company context.
 */
class ApplyTenantContext
{
    public function handle(Request $request, Closure $next): mixed
    {
        $tenant = Filament::getTenant();

        if ($tenant instanceof Tenant) {
            app(TenantManager::class)->set($tenant);
        }

        return $next($request);
    }
}
