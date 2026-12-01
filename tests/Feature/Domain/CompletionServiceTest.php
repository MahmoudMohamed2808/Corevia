<?php

use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Enums\WorkOrderStatus;
use App\Models\Currency;
use App\Models\CustomerInvoice;
use App\Models\DocumentSequence;
use App\Models\Employee;
use App\Models\Tenant;
use App\Models\WorkOrder;
use App\Models\WorkOrderItem;
use App\Services\Support\ClockService;
use App\Services\WorkOrder\CompletionService;

it('closes the work order and creates an invoice draft with lines', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $currency = Currency::factory()->create();

    DocumentSequence::query()->create([
        'document_type' => 'invoice',
        'fiscal_year' => (int) app(ClockService::class)->now()->year,
        'prefix' => 'INV-',
        'padding' => 6,
        'next_number' => 1,
    ]);

    $workOrder = WorkOrder::factory()->inProgress()->create();

    WorkOrderItem::factory()->create([
        'work_order_id' => $workOrder->id,
        'quantity' => 1,
        'unit_price' => 750.0,
        'line_total' => 750.0,
        'tax_percent' => 0,
        'is_estimate' => false,
        'is_billable' => true,
    ]);

    $employee = Employee::factory()->technician()->create();

    $completion = app(CompletionService::class)->complete($workOrder, $employee, [
        'currency_id' => $currency->id,
        'work_summary' => 'Compressor replaced.',
        'first_time_fix' => true,
    ]);

    $invoice = CustomerInvoice::query()->where('work_order_id', $workOrder->id)->first();

    expect($completion->exists)->toBeTrue()
        ->and($workOrder->fresh()->status)->toBe(WorkOrderStatus::Completed)
        ->and($invoice)->not->toBeNull()
        ->and($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->document_type)->toBe(DocumentType::Invoice)
        ->and($invoice->document_number)->not->toBeNull()
        ->and((float) $invoice->total)->toBe(750.0)
        ->and($invoice->lines()->count())->toBe(1);
});
