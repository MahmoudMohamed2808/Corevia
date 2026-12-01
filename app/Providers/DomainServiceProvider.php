<?php

namespace App\Providers;

use App\Services\Access\AuthorizationService;
use App\Services\Access\MembershipService;
use App\Services\Access\RoleService;
use App\Services\Accounting\FinancialReportService;
use App\Services\Accounting\JournalService;
use App\Services\Accounting\LedgerService;
use App\Services\Accounting\PeriodService;
use App\Services\Accounting\PostingService;
use App\Services\Asset\AssetService;
use App\Services\Asset\MaintenancePlanService;
use App\Services\Asset\WarrantyService;
use App\Services\Attendance\AttendanceAdjustmentService;
use App\Services\Attendance\AttendanceCalculationService;
use App\Services\Attendance\AttendanceEventService;
use App\Services\Attendance\AttendanceExceptionService;
use App\Services\Attendance\AttendancePolicyResolver;
use App\Services\Booking\BookingApprovalService;
use App\Services\Booking\BookingConversionService;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotService;
use App\Services\Catalog\AvailabilityService;
use App\Services\Catalog\ChecklistService;
use App\Services\Catalog\PricingResolver;
use App\Services\Catalog\ServiceCatalogService;
use App\Services\Communication\NotificationService;
use App\Services\Communication\SmsService;
use App\Services\Communication\TemplateRenderer;
use App\Services\Communication\WebhookDispatcher;
use App\Services\Communication\WhatsAppService;
use App\Services\CRM\AgreementService;
use App\Services\CRM\CustomerService;
use App\Services\CRM\CustomerSiteService;
use App\Services\CRM\PortalAccessService;
use App\Services\Finance\AllocationService;
use App\Services\Finance\CreditNoteService;
use App\Services\Finance\EtaService;
use App\Services\Finance\ExpenseService;
use App\Services\Finance\InvoiceLineService;
use App\Services\Finance\InvoiceService;
use App\Services\Finance\PaymentService;
use App\Services\Finance\TaxService;
use App\Services\Inventory\AdjustmentService;
use App\Services\Inventory\CostingService;
use App\Services\Inventory\CountService;
use App\Services\Inventory\ReservationService;
use App\Services\Inventory\StockService;
use App\Services\Inventory\TransferService;
use App\Services\Organization\BranchService;
use App\Services\Organization\DocumentNumberService;
use App\Services\Organization\SettingsService;
use App\Services\Platform\TenantProvisioningService;
use App\Services\Purchasing\PurchaseOrderService;
use App\Services\Purchasing\PurchaseRequestService;
use App\Services\Purchasing\ReceivingService;
use App\Services\Purchasing\SupplierInvoiceService;
use App\Services\Purchasing\SupplierService;
use App\Services\Purchasing\ThreeWayMatchService;
use App\Services\Scheduling\ScheduleGenerationService;
use App\Services\Scheduling\ShiftAssignmentService;
use App\Services\Scheduling\WorkScheduleService;
use App\Services\Staff\CertificationService;
use App\Services\Staff\EmployeeService;
use App\Services\Staff\SkillService;
use App\Services\Staff\TechnicianService;
use App\Services\Support\ClockService;
use App\Services\Support\FeatureLimitService;
use App\Services\Support\MoneyService;
use App\Services\Support\SequenceService;
use App\Services\Support\TenantManager;
use App\Services\System\AttachmentService;
use App\Services\System\AuditService;
use App\Services\System\ExportService;
use App\Services\System\ReportService;
use App\Services\System\UsageMeterService;
use App\Services\WorkOrder\AssignmentService;
use App\Services\WorkOrder\CompletionService;
use App\Services\WorkOrder\DispatchService;
use App\Services\WorkOrder\ServiceReportService;
use App\Services\WorkOrder\VisitService;
use App\Services\WorkOrder\WorkOrderService;
use App\Services\WorkOrder\WorkOrderStateMachine;
use Illuminate\Support\ServiceProvider;

/**
 * Registers every domain service. TenantManager is scoped (never a singleton)
 * so queue workers cannot leak a company between jobs.
 */
class DomainServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantManager::class);
        $this->app->singleton(ClockService::class);
        $this->app->singleton(MoneyService::class);
        $this->app->singleton(SequenceService::class);
        $this->app->singleton(DocumentNumberService::class);

        $this->app->bind(AuthorizationService::class);
        $this->app->bind(MembershipService::class);
        $this->app->bind(RoleService::class);
        $this->app->bind(FinancialReportService::class);
        $this->app->bind(JournalService::class);
        $this->app->bind(LedgerService::class);
        $this->app->bind(PeriodService::class);
        $this->app->bind(PostingService::class);
        $this->app->bind(AssetService::class);
        $this->app->bind(MaintenancePlanService::class);
        $this->app->bind(WarrantyService::class);
        $this->app->bind(AttendanceAdjustmentService::class);
        $this->app->bind(AttendanceCalculationService::class);
        $this->app->bind(AttendanceEventService::class);
        $this->app->bind(AttendanceExceptionService::class);
        $this->app->bind(AttendancePolicyResolver::class);
        $this->app->bind(BookingApprovalService::class);
        $this->app->bind(BookingConversionService::class);
        $this->app->bind(BookingService::class);
        $this->app->bind(SlotService::class);
        $this->app->bind(AgreementService::class);
        $this->app->bind(CustomerService::class);
        $this->app->bind(CustomerSiteService::class);
        $this->app->bind(PortalAccessService::class);
        $this->app->bind(AvailabilityService::class);
        $this->app->bind(ChecklistService::class);
        $this->app->bind(PricingResolver::class);
        $this->app->bind(ServiceCatalogService::class);
        $this->app->bind(NotificationService::class);
        $this->app->bind(SmsService::class);
        $this->app->bind(TemplateRenderer::class);
        $this->app->bind(WebhookDispatcher::class);
        $this->app->bind(WhatsAppService::class);
        $this->app->bind(AllocationService::class);
        $this->app->bind(CreditNoteService::class);
        $this->app->bind(EtaService::class);
        $this->app->bind(ExpenseService::class);
        $this->app->bind(InvoiceLineService::class);
        $this->app->bind(InvoiceService::class);
        $this->app->bind(PaymentService::class);
        $this->app->bind(TaxService::class);
        $this->app->bind(AdjustmentService::class);
        $this->app->bind(CostingService::class);
        $this->app->bind(CountService::class);
        $this->app->bind(ReservationService::class);
        $this->app->bind(StockService::class);
        $this->app->bind(TransferService::class);
        $this->app->bind(BranchService::class);
        $this->app->bind(SettingsService::class);
        $this->app->bind(TenantProvisioningService::class);
        $this->app->bind(PurchaseOrderService::class);
        $this->app->bind(PurchaseRequestService::class);
        $this->app->bind(ReceivingService::class);
        $this->app->bind(SupplierInvoiceService::class);
        $this->app->bind(SupplierService::class);
        $this->app->bind(ThreeWayMatchService::class);
        $this->app->bind(ScheduleGenerationService::class);
        $this->app->bind(ShiftAssignmentService::class);
        $this->app->bind(WorkScheduleService::class);
        $this->app->bind(CertificationService::class);
        $this->app->bind(EmployeeService::class);
        $this->app->bind(SkillService::class);
        $this->app->bind(TechnicianService::class);
        $this->app->bind(FeatureLimitService::class);
        $this->app->bind(AttachmentService::class);
        $this->app->bind(AuditService::class);
        $this->app->bind(ExportService::class);
        $this->app->bind(ReportService::class);
        $this->app->bind(UsageMeterService::class);
        $this->app->bind(AssignmentService::class);
        $this->app->bind(CompletionService::class);
        $this->app->bind(DispatchService::class);
        $this->app->bind(ServiceReportService::class);
        $this->app->bind(VisitService::class);
        $this->app->bind(WorkOrderService::class);
        $this->app->bind(WorkOrderStateMachine::class);
    }

    public function boot(): void
    {
        //
    }
}
