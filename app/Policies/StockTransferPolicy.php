<?php

namespace App\Policies;

use App\Models\StockTransfer;
use App\Models\User;
use App\Services\Support\TenantManager;

class StockTransferPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('stock_transfers.view');
    }

    public function view(User $user, StockTransfer $model): bool
    {
        return $user->can('stock_transfers.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('stock_transfers.create');
    }

    public function update(User $user, StockTransfer $model): bool
    {
        return $user->can('stock_transfers.update') && $this->isInScope($model);
    }

    public function delete(User $user, StockTransfer $model): bool
    {
        return $user->can('stock_transfers.delete') && $this->isInScope($model);
    }

    public function restore(User $user, StockTransfer $model): bool
    {
        return $user->can('stock_transfers.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, StockTransfer $model): bool
    {
        return $user->can('stock_transfers.delete') && $this->isInScope($model);
    }

    private function isInScope(StockTransfer $model): bool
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
