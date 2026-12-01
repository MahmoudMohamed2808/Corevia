<?php

namespace App\Services\Support;

use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Request-scoped holder of the active company and the branches the current
 * identity may see. Never registered as a singleton: queue workers process
 * several jobs in one process and a singleton would leak company context.
 */
class TenantManager
{
    protected ?Tenant $tenant = null;

    /** @var Collection<int, int>|null */
    protected ?Collection $branchIds = null;

    public function set(Tenant $tenant): static
    {
        if ($this->tenant?->isNot($tenant)) {
            $this->branchIds = null;
        }

        $this->tenant = $tenant;

        return $this;
    }

    public function tenant(): ?Tenant
    {
        if ($this->tenant === null) {
            $tenant = $this->resolveFromAuthenticatedUser();

            if ($tenant !== null) {
                $this->set($tenant);
            }
        }

        return $this->tenant;
    }

    public function get(): ?Tenant
    {
        return $this->tenant();
    }

    public function tenantId(): ?int
    {
        return $this->tenant()?->id;
    }

    /**
     * Branches visible to the active identity. A membership with a TENANT-scoped
     * role sees every branch; BRANCH-scoped roles see only their assigned ones.
     * With no authenticated user the process is treated as a system context.
     *
     * @return Collection<int, int>
     */
    public function branchIds(): Collection
    {
        if ($this->branchIds !== null) {
            return $this->branchIds;
        }

        $tenant = $this->tenant();

        if ($tenant === null) {
            return $this->branchIds = new Collection;
        }

        $user = Auth::user();

        if (! $user instanceof User) {
            return $this->branchIds = $tenant->branches()->pluck('id');
        }

        $membership = TenantMembership::query()
            ->where('tenant_id', $tenant->id)
            ->where('user_id', $user->id)
            ->where('status', 'ACTIVE')
            ->whereNull('deleted_at')
            ->first();

        if ($membership === null) {
            return $this->branchIds = new Collection;
        }

        if ($membership->roleAssignments()
            ->where('scope_type', 'TENANT')
            ->whereNull('revoked_at')
            ->exists()
        ) {
            return $this->branchIds = $tenant->branches()->pluck('id');
        }

        $branchIds = $membership->roleAssignments()
            ->where('scope_type', 'BRANCH')
            ->whereNull('revoked_at')
            ->pluck('branch_id')
            ->filter()
            ->values();

        return $this->branchIds = $tenant->branches()
            ->whereIn('id', $branchIds)
            ->pluck('id');
    }

    public function canAccessBranch(int $branchId): bool
    {
        return $this->branchIds()->contains($branchId);
    }

    public function assertBranchAccess(int $branchId): void
    {
        if (! $this->canAccessBranch($branchId)) {
            throw new RuntimeException('Branch is outside the active scope.');
        }
    }

    /**
     * Run a callback under an explicit company context and restore the
     * previous context afterwards, even when the callback throws.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function runFor(Tenant $tenant, Closure $callback): mixed
    {
        $previousTenant = $this->tenant;
        $previousBranchIds = $this->branchIds;

        try {
            $this->set($tenant);

            return $callback();
        } finally {
            $this->tenant = $previousTenant;
            $this->branchIds = $previousBranchIds;
        }
    }

    public function forget(): static
    {
        $this->tenant = null;
        $this->branchIds = null;

        return $this;
    }

    private function resolveFromAuthenticatedUser(): ?Tenant
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return $user->tenants()->first();
    }
}
