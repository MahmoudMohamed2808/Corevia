<?php

namespace App\Policies;

use App\Models\CustomerAgreement;
use App\Models\User;
use App\Services\Support\TenantManager;

class CustomerAgreementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('agreements.view');
    }

    public function view(User $user, CustomerAgreement $model): bool
    {
        return $user->can('agreements.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('agreements.create');
    }

    public function update(User $user, CustomerAgreement $model): bool
    {
        return $user->can('agreements.update') && $this->isInScope($model);
    }

    public function delete(User $user, CustomerAgreement $model): bool
    {
        return $user->can('agreements.delete') && $this->isInScope($model);
    }

    public function restore(User $user, CustomerAgreement $model): bool
    {
        return $user->can('agreements.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, CustomerAgreement $model): bool
    {
        return $user->can('agreements.delete') && $this->isInScope($model);
    }

    private function isInScope(CustomerAgreement $model): bool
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
