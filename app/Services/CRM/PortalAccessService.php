<?php

namespace App\Services\CRM;

use App\Data\PortalAbilitiesData;
use App\Events\CustomerUserActivated;
use App\Events\CustomerUserInvited;
use App\Events\CustomerUserRevoked;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\Customer;
use App\Models\CustomerUser;
use App\Models\User;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PortalAccessService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * @param  array{can_see_billing?: bool, can_create_bookings?: bool, can_view_assets?: bool}  $abilities
     */
    public function invite(Customer $customer, User $user, array $abilities = []): CustomerUser
    {
        return DB::transaction(function () use ($customer, $user, $abilities): CustomerUser {
            if (CustomerUser::query()
                ->where('customer_id', $customer->id)
                ->where('user_id', $user->id)
                ->exists()
            ) {
                throw new DuplicateOperationException('This user already has portal access for the customer.');
            }

            /** @var CustomerUser $customerUser */
            $customerUser = CustomerUser::query()->create([
                'public_id' => (string) Str::ulid(),
                'customer_id' => $customer->id,
                'user_id' => $user->id,
                'status' => 'INVITED',
                'can_see_billing' => $abilities['can_see_billing'] ?? true,
                'can_create_bookings' => $abilities['can_create_bookings'] ?? true,
                'can_view_assets' => $abilities['can_view_assets'] ?? true,
                'invited_at' => $this->clock->now(),
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new CustomerUserInvited($customerUser)));

            return $customerUser;
        });
    }

    public function activate(CustomerUser $customerUser): CustomerUser
    {
        if ($customerUser->status !== 'INVITED') {
            throw new InvalidTransitionException("Only an invited portal user can be activated; found {$customerUser->status}.");
        }

        return DB::transaction(function () use ($customerUser): CustomerUser {
            $customerUser->status = 'ACTIVE';
            $customerUser->activated_at = $this->clock->now();
            $customerUser->save();

            DB::afterCommit(fn (): mixed => event(new CustomerUserActivated($customerUser)));

            return $customerUser->refresh();
        });
    }

    public function revoke(CustomerUser $customerUser): CustomerUser
    {
        if ($customerUser->status === 'REVOKED') {
            throw new InvalidTransitionException('Portal access has already been revoked.');
        }

        return DB::transaction(function () use ($customerUser): CustomerUser {
            $customerUser->status = 'REVOKED';
            $customerUser->save();
            $customerUser->delete();

            DB::afterCommit(fn (): mixed => event(new CustomerUserRevoked($customerUser)));

            // refresh() applies the SoftDeletes scope, so the revoked row
            // cannot be reloaded here; the in-memory attributes are current.
            return $customerUser;
        });
    }

    public function abilitiesFor(CustomerUser $customerUser): PortalAbilitiesData
    {
        if ($customerUser->status !== 'ACTIVE') {
            return new PortalAbilitiesData(false, false, false);
        }

        return new PortalAbilitiesData(
            (bool) $customerUser->can_see_billing,
            (bool) $customerUser->can_create_bookings,
            (bool) $customerUser->can_view_assets,
        );
    }
}
