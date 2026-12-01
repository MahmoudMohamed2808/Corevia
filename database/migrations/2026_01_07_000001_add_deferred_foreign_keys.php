<?php

use App\Support\Migrations\UsesFieldOpsSchema;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Foreign keys intentionally deferred until every referenced table exists.
 * Kept in one migration so the full graph is visible in one place.
 */
return new class extends Migration
{
    use UsesFieldOpsSchema;

    public function up(): void
    {
        // Staff relations (employees is created in the foundation batch).
        $employeeRelations = [
            ['employee_branch_assignments', 'employee_id', 'fk_eba_employee'],
            ['technician_profiles', 'employee_id', 'fk_tp_employee'],
            ['employee_skills', 'employee_id', 'fk_es_employee'],
            ['employee_skills', 'verified_by_employee_id', 'fk_es_verified_by'],
            ['employee_specialties', 'employee_id', 'fk_esp_employee'],
            ['employee_certifications', 'employee_id', 'fk_ec_employee'],
            ['employee_work_schedules', 'employee_id', 'fk_ews_employee'],
            ['shift_assignments', 'employee_id', 'fk_sa_employee'],
            ['employee_leaves', 'employee_id', 'fk_el_employee'],
            ['attendance_policy_assignments', 'employee_id', 'fk_apa_employee'],
            ['attendance_records', 'employee_id', 'fk_ar_employee'],
            ['attendance_events', 'employee_id', 'fk_ae_employee'],
            ['attendance_exceptions', 'employee_id', 'fk_aex_employee'],
            ['booking_assignments', 'employee_id', 'fk_ba_employee'],
        ];

        foreach ($employeeRelations as [$table, $column, $name]) {
            $this->addComposite($table, $column, 'employees', $name);
        }

        $others = [
            ['attendance_events', 'sync_operation_id', 'sync_operations', 'fk_ae_sync_op'],
            ['services', 'required_skill_id', 'skills', 'fk_services_skill'],
            ['services', 'required_specialty_id', 'specialties', 'fk_services_specialty'],
            ['services', 'default_checklist_template_id', 'checklist_templates', 'fk_services_checklist'],
            ['service_prices', 'service_area_id', 'service_areas', 'fk_sp_area'],
            ['bookings', 'asset_id', 'assets', 'fk_b_asset'],
            ['asset_inspections', 'work_order_id', 'work_orders', 'fk_ai_wo'],
            ['asset_inspections', 'visit_id', 'visits', 'fk_ai_visit'],
            ['diagnoses', 'asset_id', 'assets', 'fk_dg_asset'],
            ['work_order_items', 'product_id', 'products', 'fk_woi_product'],
            ['visit_checklist_results', 'attachment_id', 'attachments', 'fk_vcr_attachment'],
            ['signatures', 'attachment_id', 'attachments', 'fk_sig_attachment'],
            ['service_reports', 'pdf_attachment_id', 'attachments', 'fk_sr_pdf'],
            ['expenses', 'receipt_attachment_id', 'attachments', 'fk_exp_receipt'],
        ];

        foreach ($others as [$table, $column, $parent, $name]) {
            $this->addComposite($table, $column, $parent, $name);
        }
    }

    public function down(): void
    {
        // Constraints are dropped with their tables.
    }

    private function addComposite(string $table, string $column, string $parent, string $name): void
    {
        Schema::table($table, function (Blueprint $blueprint) use ($column, $parent, $name): void {
            $this->tenantFk($blueprint, $column, $parent, $name);
        });
    }
};
