<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\User;
use App\Services\Support\TenantManager;

class AttachmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attachments.view');
    }

    public function view(User $user, Attachment $model): bool
    {
        return $user->can('attachments.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('attachments.create');
    }

    public function update(User $user, Attachment $model): bool
    {
        return $user->can('attachments.view') && $this->isInScope($model);
    }

    public function delete(User $user, Attachment $model): bool
    {
        return $user->can('attachments.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Attachment $model): bool
    {
        return $user->can('attachments.view') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Attachment $model): bool
    {
        return $user->can('attachments.delete') && $this->isInScope($model);
    }

    private function isInScope(Attachment $model): bool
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
