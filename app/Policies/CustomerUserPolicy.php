<?php

namespace App\Policies;

use App\Models\CustomerUser;
use App\Models\User;
use App\Services\Support\TenantManager;

class CustomerUserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('portal_users.view');
    }

    public function view(User $user, CustomerUser $model): bool
    {
        return $user->can('portal_users.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('portal_users.create');
    }

    public function update(User $user, CustomerUser $model): bool
    {
        return $user->can('portal_users.update') && $this->isInScope($model);
    }

    public function delete(User $user, CustomerUser $model): bool
    {
        return $user->can('portal_users.update') && $this->isInScope($model);
    }

    public function restore(User $user, CustomerUser $model): bool
    {
        return $user->can('portal_users.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, CustomerUser $model): bool
    {
        return $user->can('portal_users.update') && $this->isInScope($model);
    }

    private function isInScope(CustomerUser $model): bool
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
