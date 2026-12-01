<?php

namespace App\Policies;

use App\Models\Specialty;
use App\Models\User;
use App\Services\Support\TenantManager;

class SpecialtyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('specialties.view');
    }

    public function view(User $user, Specialty $model): bool
    {
        return $user->can('specialties.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('specialties.create');
    }

    public function update(User $user, Specialty $model): bool
    {
        return $user->can('specialties.update') && $this->isInScope($model);
    }

    public function delete(User $user, Specialty $model): bool
    {
        return $user->can('specialties.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Specialty $model): bool
    {
        return $user->can('specialties.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Specialty $model): bool
    {
        return $user->can('specialties.delete') && $this->isInScope($model);
    }

    private function isInScope(Specialty $model): bool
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
