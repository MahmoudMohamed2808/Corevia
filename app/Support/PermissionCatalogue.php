<?php

namespace App\Support;

/**
 * The single source of truth for permission codes. Codes are stable and are
 * synced to the database with `php artisan permissions:sync`; they are never
 * edited from the UI.
 */
final class PermissionCatalogue
{
    /** @var array<string, list<string>> */
    public const MODULES = [
        'branches' => ['view', 'create', 'update', 'delete'],
        'memberships' => ['view', 'create', 'update', 'delete', 'invite', 'suspend'],
        'roles' => ['view', 'create', 'update', 'delete', 'assign'],
        'employees' => ['view', 'create', 'update', 'delete', 'export'],
        'technicians' => ['view', 'update'],
        'skills' => ['view', 'create', 'update', 'delete', 'verify'],
        'specialties' => ['view', 'create', 'update', 'delete'],
        'certifications' => ['view', 'create', 'update', 'verify', 'reject'],
        'shift_templates' => ['view', 'create', 'update', 'delete'],
        'work_schedules' => ['view', 'create', 'update', 'delete', 'generate'],
        'shift_assignments' => ['view', 'create', 'update', 'delete', 'confirm'],
        'attendance_policies' => ['view', 'create', 'update', 'delete'],
        'attendance_records' => ['view', 'recalculate', 'validate', 'export'],
        'attendance_exceptions' => ['view', 'resolve', 'waive'],
        'attendance_adjustments' => ['view', 'request', 'approve', 'reject'],
        'holidays' => ['view', 'create', 'update', 'delete'],
        'leaves' => ['view', 'create', 'update', 'approve', 'reject'],
        'customers' => ['view', 'create', 'update', 'delete', 'export', 'merge', 'block'],
        'customer_types' => ['view', 'create', 'update', 'delete'],
        'agreements' => ['view', 'create', 'update', 'delete', 'activate', 'terminate'],
        'portal_users' => ['view', 'create', 'update', 'invite', 'revoke'],
        'service_categories' => ['view', 'create', 'update', 'delete'],
        'services' => ['view', 'create', 'update', 'delete', 'duplicate'],
        'service_packages' => ['view', 'create', 'update', 'delete'],
        'service_areas' => ['view', 'create', 'update', 'delete'],
        'availability_rules' => ['view', 'create', 'update', 'delete'],
        'checklist_templates' => ['view', 'create', 'update', 'delete'],
        'tax_rates' => ['view', 'create', 'update', 'delete'],
        'bookings' => ['view', 'create', 'update', 'delete', 'approve', 'reject', 'confirm', 'reschedule', 'convert'],
        'work_orders' => ['view', 'create', 'update', 'delete', 'assign', 'start', 'complete', 'cancel', 'export'],
        'visits' => ['view', 'check_in', 'check_out', 'complete'],
        'assets' => ['view', 'create', 'update', 'delete', 'transfer', 'retire'],
        'asset_categories' => ['view', 'create', 'update', 'delete'],
        'manufacturers' => ['view', 'create', 'update', 'delete'],
        'asset_models' => ['view', 'create', 'update', 'delete'],
        'warehouses' => ['view', 'create', 'update', 'delete'],
        'products' => ['view', 'create', 'update', 'delete', 'export'],
        'product_categories' => ['view', 'create', 'update', 'delete'],
        'units_of_measure' => ['view', 'create', 'update', 'delete'],
        'stock_transfers' => ['view', 'create', 'update', 'delete', 'approve', 'ship', 'receive'],
        'stock_adjustments' => ['view', 'create', 'update', 'delete', 'post'],
        'stock_counts' => ['view', 'create', 'update', 'delete', 'post'],
        'stock_movements' => ['view', 'export'],
        'suppliers' => ['view', 'create', 'update', 'delete'],
        'purchase_requests' => ['view', 'create', 'update', 'delete', 'approve', 'reject'],
        'purchase_orders' => ['view', 'create', 'update', 'delete', 'send', 'close'],
        'goods_receipts' => ['view', 'create', 'update', 'delete', 'post'],
        'supplier_invoices' => ['view', 'create', 'update', 'delete', 'post', 'void'],
        'supplier_payments' => ['view', 'create', 'update', 'delete', 'post', 'void'],
        'supplier_returns' => ['view', 'create', 'update', 'delete', 'post'],
        'customer_invoices' => ['view', 'create', 'update', 'delete', 'issue', 'void', 'export', 'submit_eta'],
        'customer_payments' => ['view', 'create', 'update', 'delete', 'post', 'void'],
        'expenses' => ['view', 'create', 'update', 'delete', 'approve', 'pay'],
        'expense_categories' => ['view', 'create', 'update', 'delete'],
        'exchange_rates' => ['view', 'create', 'update', 'delete'],
        'accounts' => ['view', 'create', 'update', 'delete'],
        'cost_centers' => ['view', 'create', 'update', 'delete'],
        'fiscal_years' => ['view', 'update', 'close'],
        'journal_entries' => ['view', 'create', 'update', 'delete', 'post', 'reverse'],
        'eta_submissions' => ['view', 'resubmit'],
        'devices' => ['view', 'update', 'revoke'],
        'sync_conflicts' => ['view', 'resolve'],
        'webhooks' => ['view', 'create', 'update', 'delete'],
        'api_clients' => ['view', 'create', 'update', 'delete'],
        'notification_templates' => ['view', 'create', 'update', 'delete'],
        'notification_deliveries' => ['view', 'retry'],
        'integration_logs' => ['view'],
        'audit_logs' => ['view', 'export'],
        'export_jobs' => ['view', 'download', 'delete'],
        'attachments' => ['view', 'create', 'delete'],
        'settings' => ['view', 'update'],
        'reports' => ['view', 'export'],
    ];

    /** @var array<string, list<string>> */
    public const PLATFORM_MODULES = [
        'tenants' => ['view', 'create', 'update', 'delete', 'suspend', 'impersonate'],
        'plans' => ['view', 'create', 'update', 'delete'],
        'features' => ['view', 'create', 'update', 'delete'],
        'addons' => ['view', 'create', 'update', 'delete'],
        'subscriptions' => ['view', 'update'],
        'platform_users' => ['view', 'create', 'update', 'delete'],
        'platform_roles' => ['view', 'create', 'update', 'delete'],
        'monitoring' => ['view'],
        'revenue' => ['view', 'export'],
    ];

    /**
     * @return list<array{code: string, module: string, name: string}>
     */
    public static function all(): array
    {
        $permissions = [];

        foreach (self::MODULES as $module => $actions) {
            foreach ($actions as $action) {
                $permissions[] = [
                    'code' => "{$module}.{$action}",
                    'module' => $module,
                    'name' => "{$module}.{$action}",
                ];
            }
        }

        return $permissions;
    }

    /**
     * @return list<array{code: string, module: string, name: string}>
     */
    public static function platform(): array
    {
        $permissions = [];

        foreach (self::PLATFORM_MODULES as $module => $actions) {
            foreach ($actions as $action) {
                $permissions[] = [
                    'code' => "platform.{$module}.{$action}",
                    'module' => $module,
                    'name' => "platform.{$module}.{$action}",
                ];
            }
        }

        return $permissions;
    }
}
