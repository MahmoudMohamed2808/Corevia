<?php

use App\Models\Account;
use App\Models\Branch;
use App\Models\Country;
use App\Models\Currency;
use App\Models\DocumentSequence as Sequence;
use App\Models\Role;
use App\Models\TenantSetting;
use App\Services\Platform\TenantProvisioningService;
use Database\Seeders\PermissionSeeder;
use Database\Seeders\ReferenceDataSeeder;

it('provisions a company with settings, roles, a main branch and sequences', function (): void {
    $this->seed([ReferenceDataSeeder::class, PermissionSeeder::class]);

    $countryId = Country::query()->where('iso2', 'EG')->value('id');
    $currencyId = Currency::query()->where('code', 'EGP')->value('id');

    $tenant = app(TenantProvisioningService::class)->provision([
        'name' => 'Test Company',
        'code' => 'TESTCO',
        'country_id' => $countryId,
        'currency_id' => $currencyId,
    ]);

    $this->activateTenant($tenant);

    expect($tenant->exists)->toBeTrue()
        ->and(TenantSetting::query()->where('tenant_id', $tenant->id)->exists())->toBeTrue()
        ->and(Role::query()->where('tenant_id', $tenant->id)->where('is_system', true)->count())->toBe(11)
        ->and(Branch::query()->where('tenant_id', $tenant->id)->where('is_main', true)->count())->toBe(1)
        ->and(Sequence::query()->where('tenant_id', $tenant->id)->count())->toBe(17)
        ->and(Account::query()->where('tenant_id', $tenant->id)->count())->toBe(11);
});
