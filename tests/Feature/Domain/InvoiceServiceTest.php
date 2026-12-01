<?php

use App\Enums\InvoiceStatus;
use App\Exceptions\Domain\InvoiceImmutableException;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\CustomerInvoice;
use App\Models\DocumentSequence;
use App\Models\Service;
use App\Models\Tenant;
use App\Services\Finance\InvoiceLineService;
use App\Services\Finance\InvoiceService;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->activateTenant(Tenant::factory()->create());
    app(ClockService::class)->setTestNow(CarbonImmutable::parse('2026-05-15 10:00:00'));

    DocumentSequence::query()->create([
        'document_type' => 'invoice',
        'fiscal_year' => 2026,
        'prefix' => 'INV-',
        'padding' => 6,
        'next_number' => 1,
        'created_at' => CarbonImmutable::parse('2026-05-15 10:00:00'),
    ]);
});

/**
 * Create an issued invoice with a single 2 x 100 service line.
 */
function issuedFinanceInvoice(): CustomerInvoice
{
    $invoice = app(InvoiceService::class)->createDraft([
        'customer_id' => Customer::factory()->create()->id,
        'branch_id' => Branch::factory()->create()->id,
        'currency_id' => Currency::factory()->create()->id,
    ]);

    $service = Service::factory()->create(['base_price' => 100]);
    app(InvoiceLineService::class)->addService($invoice, $service, ['quantity' => 2]);

    return app(InvoiceService::class)->issue($invoice);
}

it('creates an unnumbered draft and assigns a number only when issued', function (): void {
    $invoice = app(InvoiceService::class)->createDraft([
        'customer_id' => Customer::factory()->create()->id,
        'branch_id' => Branch::factory()->create()->id,
        'currency_id' => Currency::factory()->create()->id,
    ]);

    expect($invoice->status)->toBe(InvoiceStatus::Draft)
        ->and($invoice->document_number)->toStartWith('DRAFT-')
        ->and((int) DocumentSequence::query()->where('document_type', 'invoice')->value('next_number'))->toBe(1);

    $service = Service::factory()->create(['base_price' => 100]);
    app(InvoiceLineService::class)->addService($invoice, $service, ['quantity' => 2]);

    $issued = app(InvoiceService::class)->issue($invoice);

    expect($issued->status)->toBe(InvoiceStatus::Issued)
        ->and($issued->document_number)->toBe('INV-000001')
        ->and((float) $issued->total)->toBe(200.0)
        ->and((float) $issued->balance)->toBe(200.0)
        ->and((int) DocumentSequence::query()->where('document_type', 'invoice')->value('next_number'))->toBe(2);
});

it('rejects every mutation of an issued invoice', function (): void {
    $invoice = issuedFinanceInvoice();

    expect(fn () => app(InvoiceService::class)->issue($invoice))
        ->toThrow(InvoiceImmutableException::class)
        ->and(fn () => app(InvoiceService::class)->recalculate($invoice))
        ->toThrow(InvoiceImmutableException::class)
        ->and(fn () => app(InvoiceLineService::class)->addService($invoice, Service::factory()->create()))
        ->toThrow(InvoiceImmutableException::class)
        ->and(fn () => app(InvoiceLineService::class)->addDiscount($invoice, 10))
        ->toThrow(InvoiceImmutableException::class);
});
