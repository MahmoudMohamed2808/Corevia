<?php

namespace App\Policies;

use App\Models\TechnicianProfile;
use App\Models\User;
use App\Services\Support\TenantManager;

class TechnicianProfilePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('technicians.view');
    }

    public function view(User $user, TechnicianProfile $model): bool
    {
        return $user->can('technicians.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('technicians.update');
    }

    public function update(User $user, TechnicianProfile $model): bool
    {
        return $user->can('technicians.update') && $this->isInScope($model);
    }

    public function delete(User $user, TechnicianProfile $model): bool
    {
        return $user->can('technicians.update') && $this->isInScope($model);
    }

    public function restore(User $user, TechnicianProfile $model): bool
    {
        return $user->can('technicians.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, TechnicianProfile $model): bool
    {
        return $user->can('technicians.update') && $this->isInScope($model);
    }

    private function isInScope(TechnicianProfile $model): bool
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
