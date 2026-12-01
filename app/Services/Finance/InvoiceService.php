<?php

namespace App\Services\Finance;

use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use App\Events\InvoiceIssued;
use App\Exceptions\Domain\InvoiceImmutableException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\CustomerInvoice;
use App\Services\Organization\DocumentNumberService;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InvoiceService
{
    public function __construct(
        protected ClockService $clock,
        protected DocumentNumberService $documentNumbers,
        protected TaxService $taxes,
        protected MoneyService $money,
    ) {}

    /**
     * Create an unnumbered draft. The document_number column is mandatory and
     * unique, so drafts receive a temporary DRAFT-* placeholder; the real
     * sequence number is allocated only when the invoice is issued.
     *
     * @param  array{customer_id: int, branch_id: int, currency_id: int, work_order_id?: int|null, booking_id?: int|null, customer_site_id?: int|null, customer_agreement_id?: int|null, issue_date?: CarbonInterface|string|null, due_date?: CarbonInterface|string|null, exchange_rate?: float|int|string, notes?: string|null, created_by_membership_id?: int|null}  $attributes
     */
    public function createDraft(array $attributes): CustomerInvoice
    {
        if (! isset($attributes['customer_id'], $attributes['branch_id'], $attributes['currency_id'])) {
            throw new ValidationFailedException('A customer, branch and currency are required to create an invoice.');
        }

        return DB::transaction(function () use ($attributes): CustomerInvoice {
            /** @var CustomerInvoice $invoice */
            $invoice = CustomerInvoice::query()->create([
                'document_type' => DocumentType::Invoice,
                'document_number' => 'DRAFT-'.(string) Str::ulid(),
                'customer_id' => $attributes['customer_id'],
                'branch_id' => $attributes['branch_id'],
                'currency_id' => $attributes['currency_id'],
                'work_order_id' => $attributes['work_order_id'] ?? null,
                'booking_id' => $attributes['booking_id'] ?? null,
                'customer_site_id' => $attributes['customer_site_id'] ?? null,
                'customer_agreement_id' => $attributes['customer_agreement_id'] ?? null,
                'status' => InvoiceStatus::Draft,
                'issue_date' => $attributes['issue_date'] ?? $this->clock->today(),
                'due_date' => $attributes['due_date'] ?? null,
                'exchange_rate' => $attributes['exchange_rate'] ?? 1,
                'subtotal' => 0,
                'discount_total' => 0,
                'tax_total' => 0,
                'total' => 0,
                'base_total' => 0,
                'paid_amount' => 0,
                'balance' => 0,
                'notes' => $attributes['notes'] ?? null,
                'created_by_membership_id' => $attributes['created_by_membership_id'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            return $invoice;
        });
    }

    /**
     * Number, finalise and announce an invoice. From this point on its lines
     * and amounts can never be changed again.
     */
    public function issue(CustomerInvoice $invoice): CustomerInvoice
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw new InvoiceImmutableException('Only a draft invoice can be issued.');
        }

        return DB::transaction(function () use ($invoice): CustomerInvoice {
            $this->recalculate($invoice);

            $documentType = $invoice->document_type === DocumentType::CreditNote
                ? 'credit_note'
                : 'invoice';

            $invoice->document_number = $this->nextDocumentNumber($documentType);
            $invoice->status = InvoiceStatus::Issued;
            $invoice->save();

            DB::afterCommit(fn (): mixed => event(new InvoiceIssued($invoice)));

            return $invoice->refresh();
        });
    }

    public function void(CustomerInvoice $invoice, ?string $reason = null): CustomerInvoice
    {
        if (
            in_array($invoice->status, [InvoiceStatus::Paid, InvoiceStatus::Void], true)
            || (float) $invoice->paid_amount > 0
        ) {
            throw new InvoiceImmutableException('A settled or void invoice can no longer be voided.');
        }

        return DB::transaction(function () use ($invoice, $reason): CustomerInvoice {
            $invoice->status = InvoiceStatus::Void;
            $invoice->voided_at = $this->clock->now();
            $invoice->void_reason = $reason;
            $invoice->save();

            return $invoice->refresh();
        });
    }

    /**
     * Re-derive all money columns from the invoice's lines, including the tax
     * snapshots held on those lines.
     */
    public function recalculate(CustomerInvoice $invoice): CustomerInvoice
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw new InvoiceImmutableException('An issued invoice can no longer be recalculated.');
        }

        return DB::transaction(function () use ($invoice): CustomerInvoice {
            $subtotal = 0.0;
            $discountTotal = 0.0;
            $taxTotal = 0.0;
            $total = 0.0;

            foreach ($invoice->lines()->get() as $line) {
                $discount = (float) $line->discount_amount;
                $discountTotal += $discount;

                if ($line->line_type === 'DISCOUNT') {
                    $total += (float) $line->line_total;

                    continue;
                }

                $subtotal += (float) $line->quantity * (float) $line->unit_price - $discount;
                $taxTotal += (float) $line->tax_amount;
                $total += (float) $line->line_total;
            }

            $total = round($total, 4);

            if ($total < 0) {
                throw new ValidationFailedException('Invoice total cannot be negative.');
            }

            $invoice->fill([
                'subtotal' => $this->money->round($subtotal),
                'discount_total' => $this->money->round($discountTotal),
                'tax_total' => $this->money->round($taxTotal),
                'total' => $this->money->round($total),
                'base_total' => $this->money->round($total * (float) $invoice->exchange_rate),
                'paid_amount' => $this->money->round($invoice->paid_amount),
                'balance' => $this->money->round($total - (float) $invoice->paid_amount),
            ]);
            $invoice->save();

            $this->taxes->assertTotal($invoice->refresh());

            return $invoice->refresh();
        });
    }

    private function nextDocumentNumber(string $documentType): string
    {
        try {
            return $this->documentNumbers->next($documentType);
        } catch (ModelNotFoundException) {
            // Keep issuing possible before the chart of sequences is seeded.
            return strtoupper($documentType).'-'.(string) Str::ulid();
        }
    }
}
