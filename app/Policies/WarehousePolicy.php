<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Warehouse;
use App\Services\Support\TenantManager;

class WarehousePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('warehouses.view');
    }

    public function view(User $user, Warehouse $model): bool
    {
        return $user->can('warehouses.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('warehouses.create');
    }

    public function update(User $user, Warehouse $model): bool
    {
        return $user->can('warehouses.update') && $this->isInScope($model);
    }

    public function delete(User $user, Warehouse $model): bool
    {
        return $user->can('warehouses.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Warehouse $model): bool
    {
        return $user->can('warehouses.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Warehouse $model): bool
    {
        return $user->can('warehouses.delete') && $this->isInScope($model);
    }

    private function isInScope(Warehouse $model): bool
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
