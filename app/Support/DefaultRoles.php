<?php

namespace App\Support;

/**
 * System roles seeded for every new company. Custom roles are created by
 * admins; these eleven are the V1 baseline from the feature list.
 */
final class DefaultRoles
{
    /**
     * @return array<string, array{name: string, modules: list<string>, codes: list<string>, branch_scoped?: bool}>
     */
    public static function definition(): array
    {
        return [
            'company_owner' => ['name' => 'Owner / Admin', 'modules' => ['*'], 'codes' => []],
            'operations_manager' => [
                'name' => 'Operations Manager',
                'modules' => ['work_orders', 'visits', 'bookings', 'technicians', 'reports', 'assets'],
                'codes' => ['customers.view', 'employees.view'],
            ],
            'dispatcher' => [
                'name' => 'Dispatcher',
                'modules' => ['bookings', 'shift_assignments', 'technicians'],
                'codes' => ['work_orders.view', 'work_orders.assign', 'visits.view', 'customers.view'],
            ],
            'branch_manager' => [
                'name' => 'Branch Manager',
                'modules' => ['work_orders', 'visits', 'bookings', 'employees', 'attendance_records'],
                'codes' => ['customers.view', 'reports.view'],
                'branch_scoped' => true,
            ],
            'technician' => [
                'name' => 'Technician',
                'modules' => ['visits'],
                'codes' => ['work_orders.view', 'attachments.view', 'attachments.create', 'assets.view'],
            ],
            'storekeeper' => [
                'name' => 'Storekeeper',
                'modules' => ['warehouses', 'products', 'product_categories', 'units_of_measure', 'stock_transfers', 'stock_adjustments', 'stock_counts', 'stock_movements'],
                'codes' => [],
            ],
            'accountant' => [
                'name' => 'Accountant',
                'modules' => ['customer_invoices', 'customer_payments', 'expenses', 'expense_categories', 'exchange_rates', 'accounts', 'cost_centers', 'fiscal_years', 'journal_entries', 'eta_submissions'],
                'codes' => ['reports.view', 'reports.export'],
            ],
            'hr_officer' => [
                'name' => 'HR / Attendance Officer',
                'modules' => ['employees', 'skills', 'specialties', 'certifications', 'shift_templates', 'work_schedules', 'shift_assignments', 'attendance_policies', 'attendance_records', 'attendance_exceptions', 'attendance_adjustments', 'holidays', 'leaves'],
                'codes' => [],
            ],
            'customer_service' => [
                'name' => 'Customer Service',
                'modules' => ['customers', 'customer_types', 'portal_users', 'bookings'],
                'codes' => ['work_orders.view', 'customer_invoices.view'],
            ],
            'auditor' => [
                'name' => 'Auditor',
                'modules' => [],
                'codes' => array_values(array_filter(
                    array_column(PermissionCatalogue::all(), 'code'),
                    fn (string $code): bool => str_ends_with($code, '.view') || $code === 'audit_logs.export',
                )),
            ],
            'customer_portal' => [
                'name' => 'Customer Portal User',
                'modules' => [],
                'codes' => [],
            ],
        ];
    }

    /**
     * @return list<string>
     */
    public static function permissionCodesFor(string $roleCode): array
    {
        $definition = self::definition()[$roleCode] ?? null;

        if ($definition === null) {
            return [];
        }

        if (in_array('*', $definition['modules'], true)) {
            return array_column(PermissionCatalogue::all(), 'code');
        }

        $codes = array_values(array_filter(
            array_column(PermissionCatalogue::all(), 'code'),
            fn (string $code): bool => in_array(
                substr($code, 0, (int) strrpos($code, '.')),
                $definition['modules'],
                true,
            ),
        ));

        return array_values(array_unique([...$codes, ...$definition['codes']]));
    }
}
