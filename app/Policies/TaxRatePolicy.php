<?php

namespace App\Policies;

use App\Models\TaxRate;
use App\Models\User;
use App\Services\Support\TenantManager;

class TaxRatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('tax_rates.view');
    }

    public function view(User $user, TaxRate $model): bool
    {
        return $user->can('tax_rates.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('tax_rates.create');
    }

    public function update(User $user, TaxRate $model): bool
    {
        return $user->can('tax_rates.update') && $this->isInScope($model);
    }

    public function delete(User $user, TaxRate $model): bool
    {
        return $user->can('tax_rates.delete') && $this->isInScope($model);
    }

    public function restore(User $user, TaxRate $model): bool
    {
        return $user->can('tax_rates.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, TaxRate $model): bool
    {
        return $user->can('tax_rates.delete') && $this->isInScope($model);
    }

    private function isInScope(TaxRate $model): bool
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
