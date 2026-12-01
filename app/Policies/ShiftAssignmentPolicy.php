<?php

namespace App\Policies;

use App\Models\ShiftAssignment;
use App\Models\User;
use App\Services\Support\TenantManager;

class ShiftAssignmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('shift_assignments.view');
    }

    public function view(User $user, ShiftAssignment $model): bool
    {
        return $user->can('shift_assignments.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('shift_assignments.create');
    }

    public function update(User $user, ShiftAssignment $model): bool
    {
        return $user->can('shift_assignments.update') && $this->isInScope($model);
    }

    public function delete(User $user, ShiftAssignment $model): bool
    {
        return $user->can('shift_assignments.delete') && $this->isInScope($model);
    }

    public function restore(User $user, ShiftAssignment $model): bool
    {
        return $user->can('shift_assignments.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, ShiftAssignment $model): bool
    {
        return $user->can('shift_assignments.delete') && $this->isInScope($model);
    }

    private function isInScope(ShiftAssignment $model): bool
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
