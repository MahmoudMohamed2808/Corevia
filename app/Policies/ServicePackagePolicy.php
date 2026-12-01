<?php

namespace App\Policies;

use App\Models\ServicePackage;
use App\Models\User;
use App\Services\Support\TenantManager;

class ServicePackagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('service_packages.view');
    }

    public function view(User $user, ServicePackage $model): bool
    {
        return $user->can('service_packages.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('service_packages.create');
    }

    public function update(User $user, ServicePackage $model): bool
    {
        return $user->can('service_packages.update') && $this->isInScope($model);
    }

    public function delete(User $user, ServicePackage $model): bool
    {
        return $user->can('service_packages.delete') && $this->isInScope($model);
    }

    public function restore(User $user, ServicePackage $model): bool
    {
        return $user->can('service_packages.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, ServicePackage $model): bool
    {
        return $user->can('service_packages.delete') && $this->isInScope($model);
    }

    private function isInScope(ServicePackage $model): bool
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
