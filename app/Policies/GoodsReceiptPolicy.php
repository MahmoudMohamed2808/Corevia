<?php

namespace App\Policies;

use App\Models\GoodsReceipt;
use App\Models\User;
use App\Services\Support\TenantManager;

class GoodsReceiptPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('goods_receipts.view');
    }

    public function view(User $user, GoodsReceipt $model): bool
    {
        return $user->can('goods_receipts.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('goods_receipts.create');
    }

    public function update(User $user, GoodsReceipt $model): bool
    {
        return $user->can('goods_receipts.update') && $this->isInScope($model);
    }

    public function delete(User $user, GoodsReceipt $model): bool
    {
        return $user->can('goods_receipts.delete') && $this->isInScope($model);
    }

    public function restore(User $user, GoodsReceipt $model): bool
    {
        return $user->can('goods_receipts.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, GoodsReceipt $model): bool
    {
        return $user->can('goods_receipts.delete') && $this->isInScope($model);
    }

    private function isInScope(GoodsReceipt $model): bool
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
