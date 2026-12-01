<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use App\Services\Support\TenantManager;

class ServicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('services.view');
    }

    public function view(User $user, Service $model): bool
    {
        return $user->can('services.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('services.create');
    }

    public function update(User $user, Service $model): bool
    {
        return $user->can('services.update') && $this->isInScope($model);
    }

    public function delete(User $user, Service $model): bool
    {
        return $user->can('services.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Service $model): bool
    {
        return $user->can('services.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Service $model): bool
    {
        return $user->can('services.delete') && $this->isInScope($model);
    }

    private function isInScope(Service $model): bool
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
