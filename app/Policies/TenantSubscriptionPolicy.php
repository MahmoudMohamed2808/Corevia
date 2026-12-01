<?php

namespace App\Policies;

use App\Models\TenantSubscription;
use App\Models\User;
use App\Services\Support\TenantManager;

class TenantSubscriptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('subscriptions.view');
    }

    public function view(User $user, TenantSubscription $model): bool
    {
        return $user->can('subscriptions.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('subscriptions.update');
    }

    public function update(User $user, TenantSubscription $model): bool
    {
        return $user->can('subscriptions.update') && $this->isInScope($model);
    }

    public function delete(User $user, TenantSubscription $model): bool
    {
        return $user->can('subscriptions.update') && $this->isInScope($model);
    }

    public function restore(User $user, TenantSubscription $model): bool
    {
        return $user->can('subscriptions.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, TenantSubscription $model): bool
    {
        return $user->can('subscriptions.update') && $this->isInScope($model);
    }

    private function isInScope(TenantSubscription $model): bool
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
