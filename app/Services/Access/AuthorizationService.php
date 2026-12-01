<?php

namespace App\Services\Access;

use App\Models\MembershipRoleAssignment;
use App\Models\TenantMembership;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Resolves effective permissions from active role assignments, honouring
 * branch scope and expiry. The result is cached per membership per request.
 */
class AuthorizationService
{
    /**
     * @return Collection<int, string>
     */
    public function permissionsFor(TenantMembership $membership, ?int $branchId = null): Collection
    {
        $key = "membership:{$membership->id}:perms".($branchId === null ? '' : ":branch:{$branchId}");

        /** @var Collection<int, string> $permissions */
        $permissions = Cache::remember($key, now()->addMinutes(10), function () use ($membership, $branchId): Collection {
            $assignments = $membership->roleAssignments()
                ->whereNull('revoked_at')
                ->where(function ($query): void {
                    $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->with('role.permissions')
                ->get();

            return $assignments
                ->filter(function (MembershipRoleAssignment $assignment) use ($branchId): bool {
                    if ($branchId === null) {
                        return true;
                    }

                    return $assignment->scope_type === 'TENANT'
                        || $assignment->branch_id === $branchId;
                })
                ->flatMap(fn (MembershipRoleAssignment $assignment) => $assignment->role->permissions->pluck('code'))
                ->unique()
                ->values();
        });

        return $permissions;
    }

    public function can(TenantMembership $membership, string $code, ?int $branchId = null): bool
    {
        return $this->permissionsFor($membership, $branchId)->contains($code);
    }

    /**
     * @return array{tenant: bool, branches: array<int, int>}
     */
    public function effectiveScopes(TenantMembership $membership): array
    {
        $assignments = $membership->roleAssignments()->whereNull('revoked_at')->get();

        return [
            'tenant' => $assignments->contains(fn (MembershipRoleAssignment $a): bool => $a->scope_type === 'TENANT'),
            'branches' => $assignments
                ->where('scope_type', 'BRANCH')
                ->pluck('branch_id')
                ->filter()
                ->unique()
                ->values()
                ->all(),
        ];
    }

    public function invalidateCache(TenantMembership $membership): void
    {
        Cache::forget("membership:{$membership->id}:perms");

        foreach ($membership->branches()->pluck('branches.id') as $branchId) {
            Cache::forget("membership:{$membership->id}:perms:branch:{$branchId}");
        }
    }
}
