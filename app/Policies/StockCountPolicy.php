<?php

namespace App\Policies;

use App\Models\StockCount;
use App\Models\User;
use App\Services\Support\TenantManager;

class StockCountPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_counts.view');
    }

    public function view(User $user, StockCount $model): bool
    {
        return $user->can('stock_counts.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('stock_counts.create');
    }

    public function update(User $user, StockCount $model): bool
    {
        return $user->can('stock_counts.update') && $this->isInScope($model);
    }

    public function delete(User $user, StockCount $model): bool
    {
        return $user->can('stock_counts.delete') && $this->isInScope($model);
    }

    public function restore(User $user, StockCount $model): bool
    {
        return $user->can('stock_counts.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, StockCount $model): bool
    {
        return $user->can('stock_counts.delete') && $this->isInScope($model);
    }

    private function isInScope(StockCount $model): bool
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
