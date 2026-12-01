<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;
use App\Services\Support\TenantManager;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('employees.view');
    }

    public function view(User $user, Employee $model): bool
    {
        return $user->can('employees.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('employees.create');
    }

    public function update(User $user, Employee $model): bool
    {
        return $user->can('employees.update') && $this->isInScope($model);
    }

    public function delete(User $user, Employee $model): bool
    {
        return $user->can('employees.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Employee $model): bool
    {
        return $user->can('employees.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Employee $model): bool
    {
        return $user->can('employees.delete') && $this->isInScope($model);
    }

    private function isInScope(Employee $model): bool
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
