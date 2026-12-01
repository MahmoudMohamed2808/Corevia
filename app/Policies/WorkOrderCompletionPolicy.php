<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WorkOrderCompletion;
use App\Services\Support\TenantManager;

class WorkOrderCompletionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('work_orders.view');
    }

    public function view(User $user, WorkOrderCompletion $model): bool
    {
        return $user->can('work_orders.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('work_orders.create');
    }

    public function update(User $user, WorkOrderCompletion $model): bool
    {
        return $user->can('work_orders.update') && $this->isInScope($model);
    }

    public function delete(User $user, WorkOrderCompletion $model): bool
    {
        return $user->can('work_orders.delete') && $this->isInScope($model);
    }

    public function restore(User $user, WorkOrderCompletion $model): bool
    {
        return $user->can('work_orders.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, WorkOrderCompletion $model): bool
    {
        return $user->can('work_orders.delete') && $this->isInScope($model);
    }

    private function isInScope(WorkOrderCompletion $model): bool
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
