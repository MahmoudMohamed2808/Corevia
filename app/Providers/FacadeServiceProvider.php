<?php

namespace App\Providers;

use App\Support\Facades\Audit;
use App\Support\Facades\Entitlements;
use App\Support\Facades\Money;
use App\Support\Facades\Tenant;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Support\ServiceProvider;

class FacadeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $loader = AliasLoader::getInstance();

        $loader->alias('Tenant', Tenant::class);
        $loader->alias('Entitlements', Entitlements::class);
        $loader->alias('Money', Money::class);
        $loader->alias('Audit', Audit::class);
    }
}
