<?php

namespace App\Services\Access;

use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Permission;
use App\Models\Role;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Support\Facades\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleService
{
    public function __construct(
        protected ClockService $clock,
        protected AuthorizationService $authorization,
    ) {}

    /**
     * @param  array{name: string, code?: string, description?: string|null}  $attributes
     */
    public function createRole(array $attributes): Role
    {
        $tenantId = app(TenantManager::class)->tenantId();

        if ($tenantId === null) {
            throw new ValidationFailedException('A company context is required to create a role.');
        }

        return DB::transaction(function () use ($attributes, $tenantId): Role {
            $role = Role::query()->create([
                'tenant_id' => $tenantId,
                'public_id' => (string) Str::ulid(),
                'code' => $attributes['code'] ?? Str::slug($attributes['name']),
                'name' => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'is_system' => false,
                'is_active' => true,
                'created_at' => $this->clock->now(),
            ]);

            return $role;
        });
    }

    /**
     * @param  array<int, int>  $permissionIds
     */
    public function syncPermissions(Role $role, array $permissionIds): Role
    {
        if ($role->is_system) {
            throw new ValidationFailedException('System roles cannot be modified without elevated access.');
        }

        return DB::transaction(function () use ($role, $permissionIds): Role {
            $old = $role->permissions()->pluck('permissions.id')->all();
            $role->permissions()->sync($permissionIds);
            $role->load('permissions');

            $new = $role->permissions()->pluck('permissions.id')->all();
            Audit::record('role.permissions_synced', $role, ['permissions' => $old], ['permissions' => $new]);

            return $role;
        });
    }

    public function duplicate(Role $role): Role
    {
        return DB::transaction(function () use ($role): Role {
            /** @var Role $copy */
            $copy = $role->replicate()->fill([
                'public_id' => (string) Str::ulid(),
                'code' => $role->code.'_copy_'.Str::lower(Str::random(4)),
                'name' => $role->name.' (copy)',
                'is_system' => false,
                'deleted_at' => null,
            ]);
            $copy->save();

            $copy->permissions()->sync($role->permissions()->pluck('permissions.id')->all());

            return $copy;
        });
    }

    public function deactivate(Role $role): void
    {
        DB::transaction(function () use ($role): void {
            if ($role->is_system) {
                throw new ValidationFailedException('System roles cannot be deactivated.');
            }

            $role->update(['is_active' => false]);
        });
    }

    /**
     * @return array<int, string>
     */
    public function permissionCodes(): array
    {
        return Permission::query()->pluck('code')->all();
    }
}
