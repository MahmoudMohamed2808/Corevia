<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Webhook;
use App\Services\Support\TenantManager;

class WebhookPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('webhooks.view');
    }

    public function view(User $user, Webhook $model): bool
    {
        return $user->can('webhooks.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('webhooks.create');
    }

    public function update(User $user, Webhook $model): bool
    {
        return $user->can('webhooks.update') && $this->isInScope($model);
    }

    public function delete(User $user, Webhook $model): bool
    {
        return $user->can('webhooks.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Webhook $model): bool
    {
        return $user->can('webhooks.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Webhook $model): bool
    {
        return $user->can('webhooks.delete') && $this->isInScope($model);
    }

    private function isInScope(Webhook $model): bool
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
