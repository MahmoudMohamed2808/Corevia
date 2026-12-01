<?php

namespace App\Policies;

use App\Models\FiscalYear;
use App\Models\User;
use App\Services\Support\TenantManager;

class FiscalYearPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('fiscal_years.view');
    }

    public function view(User $user, FiscalYear $model): bool
    {
        return $user->can('fiscal_years.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('fiscal_years.update');
    }

    public function update(User $user, FiscalYear $model): bool
    {
        return $user->can('fiscal_years.update') && $this->isInScope($model);
    }

    public function delete(User $user, FiscalYear $model): bool
    {
        return $user->can('fiscal_years.update') && $this->isInScope($model);
    }

    public function restore(User $user, FiscalYear $model): bool
    {
        return $user->can('fiscal_years.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, FiscalYear $model): bool
    {
        return $user->can('fiscal_years.update') && $this->isInScope($model);
    }

    private function isInScope(FiscalYear $model): bool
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
