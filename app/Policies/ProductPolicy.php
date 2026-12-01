<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;
use App\Services\Support\TenantManager;

class ProductPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('products.view');
    }

    public function view(User $user, Product $model): bool
    {
        return $user->can('products.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('products.create');
    }

    public function update(User $user, Product $model): bool
    {
        return $user->can('products.update') && $this->isInScope($model);
    }

    public function delete(User $user, Product $model): bool
    {
        return $user->can('products.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Product $model): bool
    {
        return $user->can('products.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Product $model): bool
    {
        return $user->can('products.delete') && $this->isInScope($model);
    }

    private function isInScope(Product $model): bool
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
