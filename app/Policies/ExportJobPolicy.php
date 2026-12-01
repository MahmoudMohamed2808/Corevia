<?php

namespace App\Policies;

use App\Models\ExportJob;
use App\Models\User;
use App\Services\Support\TenantManager;

class ExportJobPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('export_jobs.view');
    }

    public function view(User $user, ExportJob $model): bool
    {
        return $user->can('export_jobs.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('export_jobs.view');
    }

    public function update(User $user, ExportJob $model): bool
    {
        return $user->can('export_jobs.view') && $this->isInScope($model);
    }

    public function delete(User $user, ExportJob $model): bool
    {
        return $user->can('export_jobs.delete') && $this->isInScope($model);
    }

    public function restore(User $user, ExportJob $model): bool
    {
        return $user->can('export_jobs.view') && $this->isInScope($model);
    }

    public function forceDelete(User $user, ExportJob $model): bool
    {
        return $user->can('export_jobs.delete') && $this->isInScope($model);
    }

    private function isInScope(ExportJob $model): bool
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
