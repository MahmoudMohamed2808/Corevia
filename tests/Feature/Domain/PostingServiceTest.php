<?php

use App\Enums\AccountType;
use App\Enums\JournalStatus;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\Branch;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\DocumentSequence;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use App\Models\Service;
use App\Models\TaxRate;
use App\Models\Tenant;
use App\Services\Finance\InvoiceLineService;
use App\Services\Finance\InvoiceService;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->activateTenant(Tenant::factory()->create());
    app(ClockService::class)->setTestNow(CarbonImmutable::parse('2026-05-15 10:00:00'));

    foreach (['invoice' => 'INV-', 'journal_entry' => 'JE-'] as $type => $prefix) {
        DocumentSequence::query()->create([
            'document_type' => $type,
            'fiscal_year' => 2026,
            'prefix' => $prefix,
            'padding' => 6,
            'next_number' => 1,
            'created_at' => CarbonImmutable::parse('2026-05-15 10:00:00'),
        ]);
    }

    Account::factory()->create([
        'code' => '1101',
        'name' => 'Customers receivable',
        'account_type' => AccountType::Asset,
        'normal_balance' => 'DEBIT',
    ]);
    Account::factory()->create([
        'code' => '4001',
        'name' => 'Service revenue',
        'account_type' => AccountType::Revenue,
        'normal_balance' => 'CREDIT',
    ]);
    Account::factory()->create([
        'code' => '2101',
        'name' => 'Output VAT',
        'account_type' => AccountType::Liability,
        'normal_balance' => 'CREDIT',
    ]);

    $fiscalYear = FiscalYear::query()->create([
        'name' => '2026',
        'starts_on' => '2026-01-01',
        'ends_on' => '2026-12-31',
        'status' => 'OPEN',
        'created_at' => CarbonImmutable::parse('2026-05-15 10:00:00'),
    ]);

    AccountingPeriod::query()->create([
        'fiscal_year_id' => $fiscalYear->id,
        'period_number' => 5,
        'starts_on' => '2026-05-01',
        'ends_on' => '2026-05-31',
        'status' => 'OPEN',
        'created_at' => CarbonImmutable::parse('2026-05-15 10:00:00'),
    ]);
});

it('posts an issued invoice as a balanced journal entry', function (): void {
    $taxRate = TaxRate::factory()->create(['rate_percent' => 14]);
    $service = Service::factory()->create([
        'base_price' => 100,
        'tax_rate_id' => $taxRate->id,
    ]);

    $invoice = app(InvoiceService::class)->createDraft([
        'customer_id' => Customer::factory()->create()->id,
        'branch_id' => Branch::factory()->create()->id,
        'currency_id' => Currency::factory()->create()->id,
    ]);
    app(InvoiceLineService::class)->addService($invoice, $service, ['quantity' => 2]);
    $invoice = app(InvoiceService::class)->issue($invoice);

    expect((float) $invoice->total)->toBe(228.0);

    // InvoiceIssued is handled by PostInvoiceToLedger, so the journal entry
    // already exists at this point.
    $entry = JournalEntry::query()
        ->where('source_type', 'customer_invoice')
        ->where('source_public_id', $invoice->public_id)
        ->firstOrFail();

    expect($entry->status)->toBe(JournalStatus::Posted)
        ->and($entry->source_type)->toBe('customer_invoice')
        ->and($entry->source_public_id)->toBe($invoice->public_id)
        ->and((float) $entry->total_debit)->toBe(228.0)
        ->and((float) $entry->total_credit)->toBe(228.0)
        ->and($entry->lines()->count())->toBe(3)
        ->and((float) JournalEntryLine::query()->where('journal_entry_id', $entry->id)->sum('debit_amount'))
        ->toBe((float) JournalEntryLine::query()->where('journal_entry_id', $entry->id)->sum('credit_amount'))
        ->and(JournalEntry::query()->whereKey($entry->id)->value('posted_at'))->not->toBeNull()
        ->and($invoice->refresh()->posted_at)->not->toBeNull();

    $debits = JournalEntryLine::query()
        ->where('journal_entry_id', $entry->id)
        ->join('accounts', 'accounts.id', '=', 'journal_entry_lines.account_id')
        ->select(['accounts.code', 'journal_entry_lines.debit_amount', 'journal_entry_lines.credit_amount'])
        ->get()
        ->mapWithKeys(fn ($line): array => [$line->code => (float) $line->debit_amount + (float) $line->credit_amount])
        ->all();

    ksort($debits);

    expect($debits)->toBe([
        '1101' => 228.0,
        '2101' => 28.0,
        '4001' => 200.0,
    ]);
});
