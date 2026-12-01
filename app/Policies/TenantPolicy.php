<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;
use App\Services\Support\TenantManager;

class TenantPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tenants.view');
    }

    public function view(User $user, Tenant $model): bool
    {
        return $user->can('tenants.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('tenants.create');
    }

    public function update(User $user, Tenant $model): bool
    {
        return $user->can('tenants.update') && $this->isInScope($model);
    }

    public function delete(User $user, Tenant $model): bool
    {
        return $user->can('tenants.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Tenant $model): bool
    {
        return $user->can('tenants.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Tenant $model): bool
    {
        return $user->can('tenants.delete') && $this->isInScope($model);
    }

    private function isInScope(Tenant $model): bool
    {
        $tenantManager = app(TenantManager::class);
        $attributes = $model->getAttributes();

        if (array_key_exists('tenant_id', $attributes)
            && $attributes['tenant_id'] !== null
            && (int) $attributes['tenant_id'] !== $tenantManager->tenantId()
        ) {
            return false;
        }

        if (array_key_exists('branch_id', $attributes)
            && $attributes['branch_id'] !== null
            && ! $tenantManager->canAccessBranch((int) $attributes['branch_id'])
        ) {
            return false;
        }

        return true;
    }
}
