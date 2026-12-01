<?php

use App\Models\Customer;
use App\Models\MembershipRoleAssignment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Tenant;
use App\Models\TenantMembership;
use App\Models\User;
use App\Policies\CustomerPolicy;
use App\Services\Access\AuthorizationService;
use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

/**
 * Wire permission codes into the Gate for the duration of these tests, the
 * same way the application's authorization layer does.
 */
beforeEach(function (): void {
    Cache::flush();

    Gate::before(function (User $user, string $ability): ?bool {
        $tenantId = app(TenantManager::class)->tenantId();

        if ($tenantId === null) {
            return null;
        }

        $membership = TenantMembership::query()
            ->where('tenant_id', $tenantId)
            ->where('user_id', $user->id)
            ->where('status', 'ACTIVE')
            ->first();

        if ($membership === null) {
            return null;
        }

        return app(AuthorizationService::class)->can($membership, $ability) ? true : null;
    });
});

/**
 * Give the user an "owner" role that carries customers.view, assigned through
 * tenant_memberships / role_permissions.
 */
function policyMatrixGrantCustomerView(Tenant $tenant, User $user): void
{
    $permission = Permission::factory()->create([
        'code' => 'customers.view',
        'module' => 'customers',
        'name' => 'customers.view',
    ]);

    $role = Role::factory()->create(['tenant_id' => $tenant->id]);

    RolePermission::factory()->create([
        'tenant_id' => $tenant->id,
        'role_id' => $role->id,
        'permission_id' => $permission->id,
    ]);

    $membership = TenantMembership::factory()->create([
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
    ]);

    MembershipRoleAssignment::factory()->create([
        'tenant_id' => $tenant->id,
        'tenant_membership_id' => $membership->id,
        'role_id' => $role->id,
        'scope_type' => 'TENANT',
    ]);
}

it('grants view when the owner role carries the permission', function (): void {
    $tenant = Tenant::factory()->create();
    $user = User::factory()->create();

    $this->activateTenant($tenant);
    policyMatrixGrantCustomerView($tenant, $user);

    $customer = Customer::factory()->create(['tenant_id' => $tenant->id]);

    $this->activateTenant($tenant, $user);

    expect(app(CustomerPolicy::class)->view($user, $customer))->toBeTrue()
        ->and(Gate::forUser($user)->allows('view', $customer))->toBeTrue();
});

it('denies view for a model belonging to another tenant', function (): void {
    $tenant = Tenant::factory()->create();
    $otherTenant = Tenant::factory()->create();
    $user = User::factory()->create();

    $this->activateTenant($tenant);
    policyMatrixGrantCustomerView($tenant, $user);

    $foreignCustomer = app(TenantManager::class)->runFor(
        $otherTenant,
        fn (): Customer => Customer::factory()->create(['tenant_id' => $otherTenant->id]),
    );

    $this->activateTenant($tenant, $user);

    expect(app(CustomerPolicy::class)->view($user, $foreignCustomer))->toBeFalse()
        ->and(Gate::forUser($user)->allows('view', $foreignCustomer))->toBeFalse();
});
