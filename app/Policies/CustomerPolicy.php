<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;
use App\Services\Support\TenantManager;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customers.view');
    }

    public function view(User $user, Customer $model): bool
    {
        return $user->can('customers.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('customers.create');
    }

    public function update(User $user, Customer $model): bool
    {
        return $user->can('customers.update') && $this->isInScope($model);
    }

    public function delete(User $user, Customer $model): bool
    {
        return $user->can('customers.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Customer $model): bool
    {
        return $user->can('customers.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Customer $model): bool
    {
        return $user->can('customers.delete') && $this->isInScope($model);
    }

    private function isInScope(Customer $model): bool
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
