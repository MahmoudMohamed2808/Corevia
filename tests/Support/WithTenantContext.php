<?php

namespace Tests\Support;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Support\TenantManager;

trait WithTenantContext
{
    protected function activateTenant(Tenant $tenant, ?User $user = null): void
    {
        app(TenantManager::class)->set($tenant);

        if ($user !== null) {
            $this->actingAs($user);
        }
    }

    protected function memberFor(Tenant $tenant, ?User $user = null): User
    {
        $user ??= User::factory()->create();

        TenantMembership::query()->create([
            'tenant_id' => $tenant->id,
            'user_id' => $user->id,
            'status' => 'ACTIVE',
            'joined_at' => now(),
        ]);

        return $user;
    }

    protected function forgetTenantContext(): void
    {
        app(TenantManager::class)->forget();
    }
}
