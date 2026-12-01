<?php

namespace App\Policies;

use App\Models\Expense;
use App\Models\User;
use App\Services\Support\TenantManager;

class ExpensePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('expenses.view');
    }

    public function view(User $user, Expense $model): bool
    {
        return $user->can('expenses.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('expenses.create');
    }

    public function update(User $user, Expense $model): bool
    {
        return $user->can('expenses.update') && $this->isInScope($model);
    }

    public function delete(User $user, Expense $model): bool
    {
        return $user->can('expenses.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Expense $model): bool
    {
        return $user->can('expenses.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Expense $model): bool
    {
        return $user->can('expenses.delete') && $this->isInScope($model);
    }

    private function isInScope(Expense $model): bool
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
