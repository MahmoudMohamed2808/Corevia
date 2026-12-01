<?php

namespace App\Policies;

use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Support\TenantManager;

class TenantMembershipPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('memberships.view');
    }

    public function view(User $user, TenantMembership $model): bool
    {
        return $user->can('memberships.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('memberships.create');
    }

    public function update(User $user, TenantMembership $model): bool
    {
        return $user->can('memberships.update') && $this->isInScope($model);
    }

    public function delete(User $user, TenantMembership $model): bool
    {
        return $user->can('memberships.delete') && $this->isInScope($model);
    }

    public function restore(User $user, TenantMembership $model): bool
    {
        return $user->can('memberships.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, TenantMembership $model): bool
    {
        return $user->can('memberships.delete') && $this->isInScope($model);
    }

    private function isInScope(TenantMembership $model): bool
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
