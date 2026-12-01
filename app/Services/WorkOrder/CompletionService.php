<?php

namespace App\Services\WorkOrder;

use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\WorkOrderStatus;
use App\Events\WorkOrderCompleted;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\ChecklistTemplateItem;
use App\Models\Currency;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\Employee;
use App\Models\TenantSetting;
use App\Models\VisitChecklistResult;
use App\Models\WorkOrder;
use App\Models\WorkOrderCompletion;
use App\Models\WorkOrderItem;
use App\Models\WorkOrderMaterial;
use App\Services\Support\ClockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Closes a work order after its checklist and materials are settled, records
 * the completion and opens an invoice draft with lines copied from the billable
 * work-order items.
 */
class CompletionService
{
    public function __construct(
        protected ClockService $clock,
        protected WorkOrderStateMachine $stateMachine,
        protected WorkOrderService $workOrders,
    ) {}

    /**
     * @param  array{
     *     work_summary?: string|null,
     *     first_time_fix?: bool|null,
     *     customer_rating?: int|null,
     *     customer_rating_note?: string|null,
     *     follow_up_required?: bool,
     *     follow_up_reason?: string|null,
     *     currency_id?: int,
     *     created_by_membership_id?: int|null
     * }  $data
     */
    public function complete(WorkOrder $workOrder, Employee $employee, array $data = []): WorkOrderCompletion
    {
        $this->assertChecklistComplete($workOrder);
        $this->assertMaterialsIssued($workOrder);

        return DB::transaction(function () use ($workOrder, $employee, $data): WorkOrderCompletion {
            $this->workOrders->calculateTotals($workOrder);

            $this->stateMachine->transition($workOrder, WorkOrderStatus::Completed, 'Work completed');

            $workOrder->actual_total = $workOrder->estimated_total;
            $workOrder->save();

            $completion = WorkOrderCompletion::query()->create([
                'work_order_id' => $workOrder->id,
                'completed_by_employee_id' => $employee->id,
                'completed_at' => $this->clock->now(),
                'work_summary' => $data['work_summary'] ?? null,
                'first_time_fix' => $data['first_time_fix'] ?? null,
                'customer_rating' => $data['customer_rating'] ?? null,
                'customer_rating_note' => $data['customer_rating_note'] ?? null,
                'follow_up_required' => $data['follow_up_required'] ?? false,
                'follow_up_reason' => $data['follow_up_reason'] ?? null,
            ]);

            $this->createInvoiceDraft($workOrder, $data);

            DB::afterCommit(function () use ($workOrder, $completion): void {
                event(new WorkOrderCompleted($workOrder, $completion));
            });

            return $completion;
        });
    }

    /**
     * Every required checklist item of the service's active templates must have
     * a passing, completed result on one of the work order's visits.
     */
    public function assertChecklistComplete(WorkOrder $workOrder): void
    {
        $serviceId = $workOrder->service_id;

        if ($serviceId === null) {
            return;
        }

        $requiredItemIds = ChecklistTemplateItem::query()
            ->whereHas('template', function (Builder $query) use ($serviceId): void {
                $query->where('service_id', $serviceId);
            })
            ->where('is_required', true)
            ->pluck('id');

        if ($requiredItemIds->isEmpty()) {
            return;
        }

        $visitIds = $workOrder->visits()->pluck('id');

        foreach ($requiredItemIds as $itemId) {
            $passed = VisitChecklistResult::query()
                ->whereIn('visit_id', $visitIds)
                ->where('checklist_template_item_id', $itemId)
                ->where('is_failed', false)
                ->whereNotNull('completed_at')
                ->exists();

            if (! $passed) {
                throw new ValidationFailedException('All required checklist items must pass before completion.');
            }
        }
    }

    public function assertMaterialsIssued(WorkOrder $workOrder): void
    {
        $unissued = WorkOrderMaterial::query()
            ->where('work_order_id', $workOrder->id)
            ->whereNull('stock_movement_id')
            ->exists();

        if ($unissued) {
            throw new ValidationFailedException('All consumed materials must be issued from stock before completion.');
        }
    }

    /**
     * @param  array{currency_id?: int, created_by_membership_id?: int|null}  $data
     */
    private function createInvoiceDraft(WorkOrder $workOrder, array $data): CustomerInvoice
    {
        $currencyId = $data['currency_id']
            ?? TenantSetting::query()->where('tenant_id', $workOrder->tenant_id)->value('default_currency_id')
            ?? Currency::query()->value('id');

        if ($currencyId === null) {
            throw new ValidationFailedException('A currency is required to create an invoice draft.');
        }

        $total = (float) $workOrder->estimated_total;

        $invoice = CustomerInvoice::query()->create([
            'document_type' => DocumentType::Invoice,
            'customer_id' => $workOrder->customer_id,
            'customer_site_id' => $workOrder->customer_site_id,
            'work_order_id' => $workOrder->id,
            'branch_id' => $workOrder->branch_id,
            'currency_id' => $currencyId,
            'status' => InvoiceStatus::Draft,
            'issue_date' => $this->clock->today()->toDateString(),
            'subtotal' => $total,
            'total' => $total,
            'balance' => $total,
            'notes' => 'Invoice draft from work order completion.',
            'created_by_membership_id' => $data['created_by_membership_id'] ?? null,
        ]);

        $workOrder->items()
            ->where('is_billable', true)
            ->where('is_estimate', false)
            ->get()
            ->each(function (WorkOrderItem $item, int $index) use ($invoice): void {
                CustomerInvoiceLine::query()->create([
                    'customer_invoice_id' => $invoice->id,
                    'line_type' => $item->item_type,
                    'service_id' => $item->service_id,
                    'product_id' => $item->product_id,
                    'work_order_item_id' => $item->id,
                    'description' => $item->description ?? $item->item_type,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'discount_amount' => $item->discount_amount,
                    'tax_rate_id' => $item->tax_rate_id,
                    'tax_percent' => $item->tax_percent,
                    'tax_amount' => $item->tax_amount,
                    'line_total' => $item->line_total,
                    'sort_order' => $index,
                ]);
            });

        return $invoice;
    }
}
