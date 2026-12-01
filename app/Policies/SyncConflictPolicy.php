<?php

namespace App\Policies;

use App\Models\SyncConflict;
use App\Models\User;
use App\Services\Support\TenantManager;

class SyncConflictPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('sync_conflicts.view');
    }

    public function view(User $user, SyncConflict $model): bool
    {
        return $user->can('sync_conflicts.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('sync_conflicts.view');
    }

    public function update(User $user, SyncConflict $model): bool
    {
        return $user->can('sync_conflicts.view') && $this->isInScope($model);
    }

    public function delete(User $user, SyncConflict $model): bool
    {
        return $user->can('sync_conflicts.view') && $this->isInScope($model);
    }

    public function restore(User $user, SyncConflict $model): bool
    {
        return $user->can('sync_conflicts.view') && $this->isInScope($model);
    }

    public function forceDelete(User $user, SyncConflict $model): bool
    {
        return $user->can('sync_conflicts.view') && $this->isInScope($model);
    }

    public function resolve(User $user, SyncConflict $model): bool
    {
        return $user->can('sync_conflicts.resolve') && $this->isInScope($model);
    }

    private function isInScope(SyncConflict $model): bool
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
