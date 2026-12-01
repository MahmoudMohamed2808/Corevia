<?php

namespace App\Policies;

use App\Models\Skill;
use App\Models\User;
use App\Services\Support\TenantManager;

class SkillPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('skills.view');
    }

    public function view(User $user, Skill $model): bool
    {
        return $user->can('skills.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('skills.create');
    }

    public function update(User $user, Skill $model): bool
    {
        return $user->can('skills.update') && $this->isInScope($model);
    }

    public function delete(User $user, Skill $model): bool
    {
        return $user->can('skills.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Skill $model): bool
    {
        return $user->can('skills.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Skill $model): bool
    {
        return $user->can('skills.delete') && $this->isInScope($model);
    }

    private function isInScope(Skill $model): bool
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
