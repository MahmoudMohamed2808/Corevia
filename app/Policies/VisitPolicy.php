<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Visit;
use App\Services\Support\TenantManager;

class VisitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function view(User $user, Visit $model): bool
    {
        return $user->can('visits.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('visits.view');
    }

    public function update(User $user, Visit $model): bool
    {
        return $user->can('visits.view') && $this->isInScope($model);
    }

    public function delete(User $user, Visit $model): bool
    {
        return $user->can('visits.view') && $this->isInScope($model);
    }

    public function restore(User $user, Visit $model): bool
    {
        return $user->can('visits.view') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Visit $model): bool
    {
        return $user->can('visits.view') && $this->isInScope($model);
    }

    private function isInScope(Visit $model): bool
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
