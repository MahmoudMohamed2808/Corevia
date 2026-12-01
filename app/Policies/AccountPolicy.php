<?php

namespace App\Policies;

use App\Models\Account;
use App\Models\User;
use App\Services\Support\TenantManager;

class AccountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('accounts.view');
    }

    public function view(User $user, Account $model): bool
    {
        return $user->can('accounts.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('accounts.create');
    }

    public function update(User $user, Account $model): bool
    {
        return $user->can('accounts.update') && $this->isInScope($model);
    }

    public function delete(User $user, Account $model): bool
    {
        return $user->can('accounts.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Account $model): bool
    {
        return $user->can('accounts.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Account $model): bool
    {
        return $user->can('accounts.delete') && $this->isInScope($model);
    }

    private function isInScope(Account $model): bool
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
