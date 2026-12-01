<?php

namespace App\Policies;

use App\Models\AttendanceException;
use App\Models\User;
use App\Services\Support\TenantManager;

class AttendanceExceptionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance_exceptions.view');
    }

    public function view(User $user, AttendanceException $model): bool
    {
        return $user->can('attendance_exceptions.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('attendance_exceptions.view');
    }

    public function update(User $user, AttendanceException $model): bool
    {
        return $user->can('attendance_exceptions.view') && $this->isInScope($model);
    }

    public function delete(User $user, AttendanceException $model): bool
    {
        return $user->can('attendance_exceptions.view') && $this->isInScope($model);
    }

    public function restore(User $user, AttendanceException $model): bool
    {
        return $user->can('attendance_exceptions.view') && $this->isInScope($model);
    }

    public function forceDelete(User $user, AttendanceException $model): bool
    {
        return $user->can('attendance_exceptions.view') && $this->isInScope($model);
    }

    private function isInScope(AttendanceException $model): bool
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
