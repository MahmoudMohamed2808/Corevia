<?php

namespace App\Policies;

use App\Models\AttendancePolicy;
use App\Models\User;
use App\Services\Support\TenantManager;

class AttendancePolicyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance_policies.view');
    }

    public function view(User $user, AttendancePolicy $model): bool
    {
        return $user->can('attendance_policies.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('attendance_policies.create');
    }

    public function update(User $user, AttendancePolicy $model): bool
    {
        return $user->can('attendance_policies.update') && $this->isInScope($model);
    }

    public function delete(User $user, AttendancePolicy $model): bool
    {
        return $user->can('attendance_policies.delete') && $this->isInScope($model);
    }

    public function restore(User $user, AttendancePolicy $model): bool
    {
        return $user->can('attendance_policies.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, AttendancePolicy $model): bool
    {
        return $user->can('attendance_policies.delete') && $this->isInScope($model);
    }

    private function isInScope(AttendancePolicy $model): bool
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
