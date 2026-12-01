<?php

namespace App\Policies;

use App\Models\Device;
use App\Models\User;
use App\Services\Support\TenantManager;

class DevicePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('devices.view');
    }

    public function view(User $user, Device $model): bool
    {
        return $user->can('devices.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('devices.update');
    }

    public function update(User $user, Device $model): bool
    {
        return $user->can('devices.update') && $this->isInScope($model);
    }

    public function delete(User $user, Device $model): bool
    {
        return $user->can('devices.update') && $this->isInScope($model);
    }

    public function restore(User $user, Device $model): bool
    {
        return $user->can('devices.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Device $model): bool
    {
        return $user->can('devices.update') && $this->isInScope($model);
    }

    private function isInScope(Device $model): bool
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
