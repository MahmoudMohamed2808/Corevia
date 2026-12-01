<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;
use App\Services\Support\TenantManager;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('roles.view');
    }

    public function view(User $user, Role $model): bool
    {
        return $user->can('roles.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('roles.create');
    }

    public function update(User $user, Role $model): bool
    {
        return $user->can('roles.update') && $this->isInScope($model);
    }

    public function delete(User $user, Role $model): bool
    {
        return $user->can('roles.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Role $model): bool
    {
        return $user->can('roles.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Role $model): bool
    {
        return $user->can('roles.delete') && $this->isInScope($model);
    }

    private function isInScope(Role $model): bool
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
