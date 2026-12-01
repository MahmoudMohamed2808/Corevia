<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use App\Services\Support\TenantManager;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('bookings.view');
    }

    public function view(User $user, Booking $model): bool
    {
        return $user->can('bookings.view') && $this->isInScope($model);
    }

    public function create(User $user): bool
    {
        return $user->can('bookings.create');
    }

    public function update(User $user, Booking $model): bool
    {
        return $user->can('bookings.update') && $this->isInScope($model);
    }

    public function delete(User $user, Booking $model): bool
    {
        return $user->can('bookings.delete') && $this->isInScope($model);
    }

    public function restore(User $user, Booking $model): bool
    {
        return $user->can('bookings.update') && $this->isInScope($model);
    }

    public function forceDelete(User $user, Booking $model): bool
    {
        return $user->can('bookings.delete') && $this->isInScope($model);
    }

    private function isInScope(Booking $model): bool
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
