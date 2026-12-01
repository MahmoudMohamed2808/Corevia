<?php

namespace App\Policies;

use App\Models\AttendanceAdjustment;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Support\TenantManager;

class AttendanceAdjustmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('attendance_adjustments.view');
    }

    public function view(User $user, AttendanceAdjustment $model): bool
    {
        return $user->can('attendance_adjustments.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('attendance_adjustments.view');
    }

    public function update(User $user, AttendanceAdjustment $model): bool
    {
        return $user->can('attendance_adjustments.view') && $this->isInScope($model);
    }

    public function delete(User $user, AttendanceAdjustment $model): bool
    {
        return $user->can('attendance_adjustments.view') && $this->isInScope($model);
    }

    public function restore(User $user, AttendanceAdjustment $model): bool
    {
        return $user->can('attendance_adjustments.view') && $this->isInScope($model);
    }

    public function forceDelete(User $user, AttendanceAdjustment $model): bool
    {
        return $user->can('attendance_adjustments.view') && $this->isInScope($model);
    }

    /** A requester must never be the reviewer of their own adjustment. */
    public function approve(User $user, AttendanceAdjustment $model): bool
    {
        if (! $user->can('attendance_adjustments.approve') || ! $this->isInScope($model)) {
            return false;
        }

        $requesterMembershipId = $model->getAttributes()['requested_by_membership_id'] ?? null;

        if ($requesterMembershipId === null) {
            return true;
        }

        $actorMembershipId = TenantMembership::query()
            ->where('tenant_id', app(TenantManager::class)->tenantId())
            ->where('user_id', $user->id)
            ->where('status', 'ACTIVE')
            ->value('id');

        return $actorMembershipId === null
            || (int) $requesterMembershipId !== (int) $actorMembershipId;
    }

    private function isInScope(AttendanceAdjustment $model): bool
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
