<?php

use App\Providers\AppServiceProvider;
use App\Providers\DomainServiceProvider;
use App\Providers\EventServiceProvider;
use App\Providers\FacadeServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\PlatformPanelProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\IntegrationServiceProvider;

return [
    AppServiceProvider::class,
    DomainServiceProvider::class,
    EventServiceProvider::class,
    IntegrationServiceProvider::class,
    FacadeServiceProvider::class,
    AdminPanelProvider::class,
    PlatformPanelProvider::class,
    FortifyServiceProvider::class,
];
