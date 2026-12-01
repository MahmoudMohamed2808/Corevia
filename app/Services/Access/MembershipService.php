<?php

namespace App\Services\Access;

use App\Exceptions\Domain\ValidationFailedException;
use App\Models\MembershipBranch;
use App\Models\MembershipRoleAssignment;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class MembershipService
{
    public function __construct(
        protected ClockService $clock,
        protected AuthorizationService $authorization,
    ) {}

    public function invite(Tenant $tenant, User $user, ?User $invitedBy = null): TenantMembership
    {
        return DB::transaction(function () use ($tenant, $user, $invitedBy): TenantMembership {
            if (TenantMembership::query()
                ->where('tenant_id', $tenant->id)
                ->where('user_id', $user->id)
                ->exists()
            ) {
                throw new ValidationFailedException('This user is already a member of the company.');
            }

            /** @var TenantMembership $membership */
            $membership = TenantMembership::query()->create([
                'tenant_id' => $tenant->id,
                'user_id' => $user->id,
                'status' => 'INVITED',
                'invited_by_user_id' => $invitedBy?->id,
                'created_at' => $this->clock->now(),
            ]);

            return $membership;
        });
    }

    public function activate(TenantMembership $membership): void
    {
        DB::transaction(function () use ($membership): void {
            $membership->update([
                'status' => 'ACTIVE',
                'joined_at' => $this->clock->now(),
            ]);

            $mainBranch = $membership->tenant->branches()->where('is_main', true)->first();

            if ($mainBranch !== null) {
                MembershipBranch::query()->firstOrCreate([
                    'tenant_id' => $membership->tenant_id,
                    'tenant_membership_id' => $membership->id,
                    'branch_id' => $mainBranch->id,
                ], [
                    'is_default' => true,
                    'created_at' => $this->clock->now(),
                ]);
            }
        });
    }

    public function suspend(TenantMembership $membership): void
    {
        $membership->update(['status' => 'SUSPENDED']);
        $this->authorization->invalidateCache($membership);
    }

    public function revoke(TenantMembership $membership): void
    {
        DB::transaction(function () use ($membership): void {
            $membership->update(['status' => 'LEFT', 'deleted_at' => $this->clock->now()]);
            $membership->roleAssignments()->update(['revoked_at' => $this->clock->now()]);
            $this->authorization->invalidateCache($membership);
        });
    }

    /**
     * @param  array<int, int>  $branchIds
     */
    public function assignBranchAccess(TenantMembership $membership, array $branchIds, ?int $defaultBranchId = null): void
    {
        DB::transaction(function () use ($membership, $branchIds, $defaultBranchId): void {
            $tenantId = $membership->tenant_id;

            foreach ($branchIds as $branchId) {
                MembershipBranch::query()->firstOrCreate([
                    'tenant_id' => $tenantId,
                    'tenant_membership_id' => $membership->id,
                    'branch_id' => $branchId,
                ], [
                    'is_default' => $branchId === $defaultBranchId,
                    'created_at' => $this->clock->now(),
                ]);
            }

            MembershipBranch::query()
                ->where('tenant_id', $tenantId)
                ->where('tenant_membership_id', $membership->id)
                ->whereNotIn('branch_id', $branchIds)
                ->delete();

            $this->authorization->invalidateCache($membership);
        });
    }

    /**
     * @param  array{role_id: int, scope_type: string, branch_id?: int|null, expires_at?: string|null}  $attributes
     */
    public function assignRole(TenantMembership $membership, array $attributes, ?TenantMembership $assignedBy = null): MembershipRoleAssignment
    {
        if ($attributes['scope_type'] === 'BRANCH' && empty($attributes['branch_id'])) {
            throw new ValidationFailedException('A branch is required for a BRANCH-scoped role.');
        }

        /** @var MembershipRoleAssignment|null $assignment */
        $assignment = MembershipRoleAssignment::query()
            ->where('tenant_id', $membership->tenant_id)
            ->where('tenant_membership_id', $membership->id)
            ->where('role_id', $attributes['role_id'])
            ->where('scope_type', $attributes['scope_type'])
            ->where('scope_branch_id', $attributes['branch_id'] ?? 0)
            ->first();

        $assignment ??= MembershipRoleAssignment::query()->create([
            'tenant_id' => $membership->tenant_id,
            'tenant_membership_id' => $membership->id,
            'role_id' => $attributes['role_id'],
            'scope_type' => $attributes['scope_type'],
            'branch_id' => $attributes['branch_id'] ?? null,
            'assigned_by_membership_id' => $assignedBy?->id,
            'starts_at' => $this->clock->now(),
            'expires_at' => $attributes['expires_at'] ?? null,
            'created_at' => $this->clock->now(),
        ]);

        $this->authorization->invalidateCache($membership);

        return $assignment;
    }
}
