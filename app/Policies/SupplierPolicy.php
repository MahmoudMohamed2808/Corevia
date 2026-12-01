<?php

namespace App\Policies;

use App\Models\Supplier;
use App\Models\User;
use App\Services\Support\TenantManager;

class SupplierPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('suppliers.view');
    }

    public function view(User $user, Supplier $model): bool
    {
        return $user->can('suppliers.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('suppliers.create');
    }

    public function update(User $user, Supplier $model): bool
    {
        return $user->can('suppliers.update') && $this->isInScope($model);
    }

    public function delete(User $user, Supplier $model): bool
    {
        return $user->can('suppliers.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Supplier $model): bool
    {
        return $user->can('suppliers.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Supplier $model): bool
    {
        return $user->can('suppliers.delete') && $this->isInScope($model);
    }

    private function isInScope(Supplier $model): bool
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
