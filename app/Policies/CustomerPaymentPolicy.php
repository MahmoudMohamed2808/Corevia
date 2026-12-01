<?php

namespace App\Policies;

use App\Models\CustomerPayment;
use App\Models\User;
use App\Services\Support\TenantManager;

class CustomerPaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('customer_payments.view');
    }

    public function view(User $user, CustomerPayment $model): bool
    {
        return $user->can('customer_payments.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('customer_payments.create');
    }

    public function update(User $user, CustomerPayment $model): bool
    {
        return $user->can('customer_payments.update') && $this->isInScope($model);
    }

    public function delete(User $user, CustomerPayment $model): bool
    {
        return $user->can('customer_payments.delete') && $this->isInScope($model);
    }

    public function restore(User $user, CustomerPayment $model): bool
    {
        return $user->can('customer_payments.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, CustomerPayment $model): bool
    {
        return $user->can('customer_payments.delete') && $this->isInScope($model);
    }

    private function isInScope(CustomerPayment $model): bool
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
