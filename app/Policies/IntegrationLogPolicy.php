<?php

namespace App\Policies;

use App\Models\IntegrationLog;
use App\Models\User;
use App\Services\Support\TenantManager;

/**
 * Read-only: this trail is immutable and has no update or delete operations.
 */
class IntegrationLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('integration_logs.view');
    }

    public function view(User $user, IntegrationLog $model): bool
    {
        return $user->can('integration_logs.view') && $this->isInScope($model);
    }

    private function isInScope(IntegrationLog $model): bool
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
