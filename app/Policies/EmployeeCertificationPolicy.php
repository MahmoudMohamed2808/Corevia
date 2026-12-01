<?php

namespace App\Policies;

use App\Models\EmployeeCertification;
use App\Models\User;
use App\Services\Support\TenantManager;

class EmployeeCertificationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('certifications.view');
    }

    public function view(User $user, EmployeeCertification $model): bool
    {
        return $user->can('certifications.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('certifications.create');
    }

    public function update(User $user, EmployeeCertification $model): bool
    {
        return $user->can('certifications.update') && $this->isInScope($model);
    }

    public function delete(User $user, EmployeeCertification $model): bool
    {
        return $user->can('certifications.update') && $this->isInScope($model);
    }

    public function restore(User $user, EmployeeCertification $model): bool
    {
        return $user->can('certifications.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, EmployeeCertification $model): bool
    {
        return $user->can('certifications.update') && $this->isInScope($model);
    }

    private function isInScope(EmployeeCertification $model): bool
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
