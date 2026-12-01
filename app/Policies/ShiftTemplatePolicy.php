<?php

namespace App\Policies;

use App\Models\ShiftTemplate;
use App\Models\User;
use App\Services\Support\TenantManager;

class ShiftTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('shift_templates.view');
    }

    public function view(User $user, ShiftTemplate $model): bool
    {
        return $user->can('shift_templates.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('shift_templates.create');
    }

    public function update(User $user, ShiftTemplate $model): bool
    {
        return $user->can('shift_templates.update') && $this->isInScope($model);
    }

    public function delete(User $user, ShiftTemplate $model): bool
    {
        return $user->can('shift_templates.delete') && $this->isInScope($model);
    }

    public function restore(User $user, ShiftTemplate $model): bool
    {
        return $user->can('shift_templates.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, ShiftTemplate $model): bool
    {
        return $user->can('shift_templates.delete') && $this->isInScope($model);
    }

    private function isInScope(ShiftTemplate $model): bool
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
