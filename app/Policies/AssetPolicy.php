<?php

namespace App\Policies;

use App\Models\Asset;
use App\Models\User;
use App\Services\Support\TenantManager;

class AssetPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('assets.view');
    }

    public function view(User $user, Asset $model): bool
    {
        return $user->can('assets.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('assets.create');
    }

    public function update(User $user, Asset $model): bool
    {
        return $user->can('assets.update') && $this->isInScope($model);
    }

    public function delete(User $user, Asset $model): bool
    {
        return $user->can('assets.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Asset $model): bool
    {
        return $user->can('assets.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Asset $model): bool
    {
        return $user->can('assets.delete') && $this->isInScope($model);
    }

    private function isInScope(Asset $model): bool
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
