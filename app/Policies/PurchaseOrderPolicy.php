<?php

namespace App\Policies;

use App\Models\PurchaseOrder;
use App\Models\User;
use App\Services\Support\TenantManager;

class PurchaseOrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('purchase_orders.view');
    }

    public function view(User $user, PurchaseOrder $model): bool
    {
        return $user->can('purchase_orders.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('purchase_orders.create');
    }

    public function update(User $user, PurchaseOrder $model): bool
    {
        return $user->can('purchase_orders.update') && $this->isInScope($model);
    }

    public function delete(User $user, PurchaseOrder $model): bool
    {
        return $user->can('purchase_orders.delete') && $this->isInScope($model);
    }

    public function restore(User $user, PurchaseOrder $model): bool
    {
        return $user->can('purchase_orders.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, PurchaseOrder $model): bool
    {
        return $user->can('purchase_orders.delete') && $this->isInScope($model);
    }

    private function isInScope(PurchaseOrder $model): bool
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
