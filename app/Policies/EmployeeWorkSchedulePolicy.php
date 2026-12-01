<?php

namespace App\Policies;

use App\Models\EmployeeWorkSchedule;
use App\Models\User;
use App\Services\Support\TenantManager;

class EmployeeWorkSchedulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('work_schedules.view');
    }

    public function view(User $user, EmployeeWorkSchedule $model): bool
    {
        return $user->can('work_schedules.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('work_schedules.create');
    }

    public function update(User $user, EmployeeWorkSchedule $model): bool
    {
        return $user->can('work_schedules.update') && $this->isInScope($model);
    }

    public function delete(User $user, EmployeeWorkSchedule $model): bool
    {
        return $user->can('work_schedules.delete') && $this->isInScope($model);
    }

    public function restore(User $user, EmployeeWorkSchedule $model): bool
    {
        return $user->can('work_schedules.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, EmployeeWorkSchedule $model): bool
    {
        return $user->can('work_schedules.delete') && $this->isInScope($model);
    }

    private function isInScope(EmployeeWorkSchedule $model): bool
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
