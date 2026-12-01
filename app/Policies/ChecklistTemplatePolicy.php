<?php

namespace App\Policies;

use App\Models\ChecklistTemplate;
use App\Models\User;
use App\Services\Support\TenantManager;

class ChecklistTemplatePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('checklist_templates.view');
    }

    public function view(User $user, ChecklistTemplate $model): bool
    {
        return $user->can('checklist_templates.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('checklist_templates.create');
    }

    public function update(User $user, ChecklistTemplate $model): bool
    {
        return $user->can('checklist_templates.update') && $this->isInScope($model);
    }

    public function delete(User $user, ChecklistTemplate $model): bool
    {
        return $user->can('checklist_templates.delete') && $this->isInScope($model);
    }

    public function restore(User $user, ChecklistTemplate $model): bool
    {
        return $user->can('checklist_templates.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, ChecklistTemplate $model): bool
    {
        return $user->can('checklist_templates.delete') && $this->isInScope($model);
    }

    private function isInScope(ChecklistTemplate $model): bool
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
