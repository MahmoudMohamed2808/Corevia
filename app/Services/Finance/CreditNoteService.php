<?php

namespace App\Services\Finance;

use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Exceptions\Domain\InvoiceImmutableException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\CustomerInvoice;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditNoteService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
        protected InvoiceService $invoices,
        protected InvoiceLineService $lines,
    ) {}

    /**
     * Create a draft credit note that points back to its parent invoice via
     * parent_invoice_id.
     *
     * @param  array{lines?: array<int, array<string, mixed>>, amount?: float|int|string, reason?: string|null, notes?: string|null, issue_date?: CarbonInterface|string|null}  $attributes
     */
    public function createFor(CustomerInvoice $invoice, array $attributes = []): CustomerInvoice
    {
        if ($invoice->document_type !== DocumentType::Invoice || $invoice->parent_invoice_id !== null) {
            throw new ValidationFailedException('A credit note can only be created for a standalone invoice.');
        }

        if (in_array($invoice->status, [InvoiceStatus::Draft, InvoiceStatus::Void], true)) {
            throw new InvoiceImmutableException('A credit note requires an issued parent invoice.');
        }

        return DB::transaction(function () use ($invoice, $attributes): CustomerInvoice {
            /** @var CustomerInvoice $creditNote */
            $creditNote = CustomerInvoice::query()->create([
                'document_type' => DocumentType::CreditNote,
                'document_number' => 'DRAFT-'.(string) Str::ulid(),
                'parent_invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'branch_id' => $invoice->branch_id,
                'currency_id' => $invoice->currency_id,
                'exchange_rate' => $invoice->exchange_rate,
                'status' => InvoiceStatus::Draft,
                'issue_date' => $attributes['issue_date'] ?? $this->clock->today(),
                'subtotal' => 0,
                'discount_total' => 0,
                'tax_total' => 0,
                'total' => 0,
                'base_total' => 0,
                'paid_amount' => 0,
                'balance' => 0,
                'notes' => $attributes['notes'] ?? $attributes['reason'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            $lines = $attributes['lines'] ?? [];

            if ($lines !== []) {
                foreach ($lines as $line) {
                    if (isset($line['service_id'])) {
                        $this->lines->addService($creditNote, (int) $line['service_id'], $line);
                    } elseif (isset($line['product_id'])) {
                        $this->lines->addPart($creditNote, (int) $line['product_id'], $line);
                    } else {
                        throw new ValidationFailedException('Each credit note line needs a service_id or product_id.');
                    }
                }
            } elseif (isset($attributes['amount'])) {
                $amount = round((float) $attributes['amount'], 4);

                if ($amount <= 0) {
                    throw new ValidationFailedException('A credit note amount must be positive.');
                }

                $lineId = DB::table('customer_invoice_lines')->insertGetId([
                    'tenant_id' => $creditNote->tenant_id,
                    'customer_invoice_id' => $creditNote->id,
                    'line_type' => 'CREDIT',
                    'description' => $attributes['reason'] ?? 'Credit note',
                    'quantity' => 1,
                    'unit_price' => $this->money->round($amount),
                    'discount_amount' => 0,
                    'tax_rate_id' => null,
                    'tax_percent' => 0,
                    'tax_amount' => 0,
                    'line_total' => $this->money->round($amount),
                    'tax_code' => null,
                    'sort_order' => 0,
                    'created_at' => $this->clock->now(),
                ]);

                if ($lineId <= 0) {
                    throw new ValidationFailedException('Unable to add the credit note line.');
                }
            } else {
                throw new ValidationFailedException('A credit note needs at least one line or an amount.');
            }

            return $this->invoices->recalculate($creditNote);
        });
    }

    public function issue(CustomerInvoice $creditNote): CustomerInvoice
    {
        if ($creditNote->document_type !== DocumentType::CreditNote || $creditNote->parent_invoice_id === null) {
            throw new ValidationFailedException('Only a credit note with a parent invoice can be issued here.');
        }

        return $this->invoices->issue($creditNote);
    }
}
