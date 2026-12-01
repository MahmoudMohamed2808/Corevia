<?php

namespace App\Services\Platform;

use App\Events\TenantProvisioned;
use App\Models\Account;
use App\Models\Branch;
use App\Models\DocumentSequence;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\Tenant;
use App\Models\TenantSetting;
use App\Models\Warehouse;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Support\DefaultRoles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates a company with everything it needs to operate: settings, eleven
 * system roles, the main branch, document sequences and the default warehouse.
 */
class TenantProvisioningService
{
    public function __construct(
        protected TenantManager $tenants,
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{name: string, code: string, country_id: int, currency_id: int, timezone?: string, status?: string}  $data
     */
    public function provision(array $data): Tenant
    {
        return DB::transaction(function () use ($data): Tenant {
            $tenant = Tenant::query()->create([
                'public_id' => (string) Str::ulid(),
                'name' => $data['name'],
                'code' => $data['code'],
                'country_id' => $data['country_id'],
                'status' => $data['status'] ?? 'TRIAL',
                'trial_ends_at' => ($data['status'] ?? 'TRIAL') === 'TRIAL'
                    ? $this->clock->now()->addDays(14)
                    : null,
            ]);

            $this->tenants->runFor($tenant, function () use ($tenant, $data): void {
                $this->createSettings($tenant, $data);
                $this->seedDefaultRoles($tenant);
                $this->createMainBranch($tenant, $data);
                $this->createSequences($tenant);
                $this->seedChartOfAccounts($tenant);
                $this->createDefaultWarehouse($tenant);
            });

            event(new TenantProvisioned($tenant));

            return $tenant;
        });
    }

    public function seedDefaultRoles(Tenant $tenant): void
    {
        $permissionIds = Permission::query()->pluck('id', 'code');

        foreach (DefaultRoles::definition() as $code => $definition) {
            $role = Role::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $code],
                [
                    'public_id' => (string) Str::ulid(),
                    'name' => $definition['name'],
                    'is_system' => true,
                    'is_active' => true,
                    'created_at' => $this->clock->now(),
                ],
            );

            foreach (DefaultRoles::permissionCodesFor($code) as $permissionCode) {
                $permissionId = $permissionIds[$permissionCode] ?? null;

                if ($permissionId === null) {
                    continue;
                }

                RolePermission::query()->firstOrCreate([
                    'tenant_id' => $tenant->id,
                    'role_id' => $role->id,
                    'permission_id' => $permissionId,
                ], ['created_at' => $this->clock->now()]);
            }
        }
    }

    public function createMainBranch(Tenant $tenant, array $data): Branch
    {
        return Branch::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'code' => 'MAIN'],
            [
                'public_id' => (string) Str::ulid(),
                'name' => $data['name'].' — Main',
                'country_id' => $data['country_id'],
                'is_main' => true,
                'is_active' => true,
                'created_at' => $this->clock->now(),
            ],
        );
    }

    public function createSequences(Tenant $tenant): void
    {
        $fiscalYear = (int) $this->clock->now()->year;

        foreach ([
            'invoice' => 'INV-',
            'credit_note' => 'CN-',
            'debit_note' => 'DN-',
            'work_order' => 'WO-',
            'booking' => 'BK-',
            'receipt' => 'RCP-',
            'expense' => 'EXP-',
            'journal_entry' => 'JV-',
            'stock_transfer' => 'TR-',
            'stock_adjustment' => 'ADJ-',
            'stock_count' => 'CNT-',
            'purchase_request' => 'PR-',
            'purchase_order' => 'PO-',
            'goods_receipt' => 'GR-',
            'supplier_invoice' => 'SINV-',
            'supplier_payment' => 'SPAY-',
            'supplier_return' => 'SRET-',
        ] as $type => $prefix) {
            $exists = DocumentSequence::query()
                ->where('tenant_id', $tenant->id)
                ->where('document_type', $type)
                ->where('fiscal_year', $fiscalYear)
                ->where('branch_scope_id', 0)
                ->exists();

            if (! $exists) {
                DocumentSequence::query()->create([
                    'tenant_id' => $tenant->id,
                    'document_type' => $type,
                    'fiscal_year' => $fiscalYear,
                    'prefix' => $prefix,
                    'padding' => 6,
                    'next_number' => 1,
                    'created_at' => $this->clock->now(),
                ]);
            }
        }
    }

    private function createSettings(Tenant $tenant, array $data): void
    {
        $plan = Plan::query()->where('code', 'starter')->first();

        TenantSetting::query()->firstOrCreate(
            ['tenant_id' => $tenant->id],
            [
                'default_currency_id' => $data['currency_id'],
                'timezone' => $data['timezone'] ?? 'Africa/Cairo',
                'locale' => 'ar',
                'booking_mode' => 'APPROVAL',
                'financial_year_start_month' => 1,
                'created_at' => $this->clock->now(),
            ],
        );

        if ($plan !== null) {
            // The subscription row itself is created by SubscriptionService;
            // seeding starts here so provisioning stays a single transaction.
            $tenant->subscriptions()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'plan_id' => $plan->id, 'status' => 'TRIALING'],
                [
                    'billing_period' => 'MONTHLY',
                    'contracted_currency_id' => $data['currency_id'],
                    'contracted_unit_amount' => 0,
                    'quantity' => 1,
                    'starts_at' => $this->clock->now(),
                    'trial_ends_at' => $this->clock->now()->addDays($plan->trial_days),
                ],
            );
        }
    }

    public function ensureChartOfAccounts(Tenant $tenant): void
    {
        $this->seedChartOfAccounts($tenant);
    }

    private function seedChartOfAccounts(Tenant $tenant): void
    {
        foreach (config('accounting.chart', []) as $account) {
            Account::query()->firstOrCreate(
                ['tenant_id' => $tenant->id, 'code' => $account['code']],
                [
                    'public_id' => (string) Str::ulid(),
                    'name' => $account['name'],
                    'account_type' => $account['account_type'],
                    'normal_balance' => $account['normal_balance'],
                    'is_postable' => true,
                    'is_active' => true,
                    'created_at' => $this->clock->now(),
                ],
            );
        }
    }

    private function createDefaultWarehouse(Tenant $tenant): void
    {
        $warehouseClass = Warehouse::class;

        if (! class_exists($warehouseClass)) {
            return;
        }

        $branch = $tenant->branches()->where('is_main', true)->first();

        if ($branch === null) {
            return;
        }

        $warehouseClass::query()->firstOrCreate(
            ['tenant_id' => $tenant->id, 'code' => 'MAIN'],
            [
                'public_id' => (string) Str::ulid(),
                'branch_id' => $branch->id,
                'name' => 'Main Warehouse',
                'warehouse_type' => 'MAIN',
                'is_default' => true,
                'created_at' => $this->clock->now(),
            ],
        );
    }
}
