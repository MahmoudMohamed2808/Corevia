<?php

namespace App\Policies;

use App\Models\StockAdjustment;
use App\Models\User;
use App\Services\Support\TenantManager;

class StockAdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_adjustments.view');
    }

    public function view(User $user, StockAdjustment $model): bool
    {
        return $user->can('stock_adjustments.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('stock_adjustments.create');
    }

    public function update(User $user, StockAdjustment $model): bool
    {
        return $user->can('stock_adjustments.update') && $this->isInScope($model);
    }

    public function delete(User $user, StockAdjustment $model): bool
    {
        return $user->can('stock_adjustments.delete') && $this->isInScope($model);
    }

    public function restore(User $user, StockAdjustment $model): bool
    {
        return $user->can('stock_adjustments.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, StockAdjustment $model): bool
    {
        return $user->can('stock_adjustments.delete') && $this->isInScope($model);
    }

    private function isInScope(StockAdjustment $model): bool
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
