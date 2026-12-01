<?php

namespace App\Services\Accounting;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Account;
use App\Models\Currency;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\Expense;
use App\Models\JournalEntry;
use App\Models\StockMovement;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PostingService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
        protected JournalService $journal,
        protected PeriodService $periods,
    ) {}

    /**
     * Post an issued invoice: debit receivables, credit service revenue, part
     * revenue and output VAT as defined in config/accounting.php.
     */
    public function postInvoice(CustomerInvoice $invoice, ?int $membershipId = null): JournalEntry
    {
        if (! in_array($invoice->status, [InvoiceStatus::Issued, InvoiceStatus::PartiallyPaid, InvoiceStatus::Paid], true)) {
            throw new ValidationFailedException('Only an issued invoice can be posted.');
        }

        if ($invoice->posted_at !== null) {
            throw new DuplicateOperationException('This invoice has already been posted.');
        }

        $this->periods->assertOpen($invoice->issue_date);

        return DB::transaction(function () use ($invoice, $membershipId): JournalEntry {
            $serviceRevenue = 0.0;
            $partRevenue = 0.0;

            foreach ($invoice->lines()->get() as $line) {
                $net = (float) $line->line_total - (float) $line->tax_amount;

                if (in_array($line->line_type, ['PART', 'PRODUCT', 'WORK_ORDER_ITEM'], true)) {
                    $partRevenue += $net;
                } else {
                    $serviceRevenue += $net;
                }
            }

            $lines = [
                [
                    'account_id' => $this->account('invoice.debit.customer_receivable')->id,
                    'debit' => $this->money->round($invoice->total),
                    'description' => "Invoice {$invoice->document_number}",
                    'customer_id' => $invoice->customer_id,
                    'branch_id' => $invoice->branch_id,
                ],
            ];

            if ($this->money->toBase($serviceRevenue) > 0) {
                $lines[] = [
                    'account_id' => $this->account('invoice.credit.service_revenue')->id,
                    'credit' => $this->money->round($serviceRevenue),
                    'description' => "Service revenue for {$invoice->document_number}",
                    'customer_id' => $invoice->customer_id,
                    'branch_id' => $invoice->branch_id,
                ];
            }

            if ($this->money->toBase($partRevenue) > 0) {
                $lines[] = [
                    'account_id' => $this->account('invoice.credit.part_revenue')->id,
                    'credit' => $this->money->round($partRevenue),
                    'description' => "Part revenue for {$invoice->document_number}",
                    'customer_id' => $invoice->customer_id,
                    'branch_id' => $invoice->branch_id,
                ];
            }

            if ($this->money->toBase($invoice->tax_total) > 0) {
                $lines[] = [
                    'account_id' => $this->account('invoice.credit.output_vat')->id,
                    'credit' => $this->money->round($invoice->tax_total),
                    'description' => "Output VAT for {$invoice->document_number}",
                    'customer_id' => $invoice->customer_id,
                    'branch_id' => $invoice->branch_id,
                ];
            }

            $entry = $this->journal->createManual([
                'entry_date' => $invoice->issue_date,
                'description' => "Posting of invoice {$invoice->document_number}",
                'currency_id' => $invoice->currency_id,
                'exchange_rate' => $invoice->exchange_rate,
                'accounting_period_id' => $this->periodIdFor($invoice->issue_date),
                'source_type' => 'customer_invoice',
                'source_public_id' => $invoice->public_id,
                'created_by_membership_id' => $membershipId,
                'lines' => $lines,
            ]);

            $this->journal->post($entry);

            $invoice->posted_at = $this->clock->now();
            $invoice->save();

            return $entry->refresh();
        });
    }

    /**
     * Debit cash or bank and credit receivables for a posted receipt.
     */
    public function postPayment(CustomerPayment $payment, ?int $membershipId = null): JournalEntry
    {
        if ($payment->status !== PaymentStatus::Posted) {
            throw new ValidationFailedException('Only a posted payment can be posted to the ledger.');
        }

        $this->assertNotAlreadyPosted('customer_payment', $payment->public_id);
        $this->periods->assertOpen($payment->received_at);

        return DB::transaction(function () use ($payment, $membershipId): JournalEntry {
            $method = strtoupper((string) $payment->method);
            $cashAccountKey = str_contains($method, 'BANK') ? 'payment.debit.bank' : 'payment.debit.cash';

            $entry = $this->journal->createManual([
                'entry_date' => $payment->received_at,
                'description' => "Posting of receipt {$payment->payment_number}",
                'currency_id' => $payment->currency_id,
                'exchange_rate' => $payment->exchange_rate,
                'accounting_period_id' => $this->periodIdFor($payment->received_at),
                'source_type' => 'customer_payment',
                'source_public_id' => $payment->public_id,
                'created_by_membership_id' => $membershipId,
                'lines' => [
                    [
                        'account_id' => $this->account($cashAccountKey)->id,
                        'debit' => $this->money->round($payment->amount),
                        'description' => "Receipt {$payment->payment_number}",
                        'customer_id' => $payment->customer_id,
                        'branch_id' => $payment->branch_id,
                    ],
                    [
                        'account_id' => $this->account('payment.credit.customer_receivable')->id,
                        'credit' => $this->money->round($payment->amount),
                        'description' => "Receipt {$payment->payment_number}",
                        'customer_id' => $payment->customer_id,
                        'branch_id' => $payment->branch_id,
                    ],
                ],
            ]);

            return $this->journal->post($entry)->refresh();
        });
    }

    /**
     * Debit cost of sales and credit inventory for a stock movement or an
     * already-normalised cost payload.
     *
     * @param  StockMovement|array{amount: float|int|string, entry_date?: CarbonInterface|string|null, description?: string, currency_id?: int|null, source_public_id?: string|null, branch_id?: int|null, work_order_id?: int|null, exchange_rate?: float|int|string}  $source
     */
    public function postStock(StockMovement|array $source, ?int $membershipId = null): JournalEntry
    {
        if ($source instanceof StockMovement) {
            $data = [
                'amount' => $source->total_cost,
                'entry_date' => $source->occurred_at ?? $this->clock->now(),
                'description' => 'Stock movement '.($source->public_id ?? $source->id),
                'currency_id' => null,
                'source_public_id' => $source->public_id,
                'exchange_rate' => 1,
            ];
        } else {
            $data = $source;
        }

        $amount = round((float) $data['amount'], 4);

        if ($amount <= 0) {
            throw new ValidationFailedException('A stock posting needs a positive cost.');
        }

        $date = $data['entry_date'] ?? $this->clock->now();
        $sourcePublicId = $data['source_public_id'] ?? null;

        if ($sourcePublicId !== null) {
            $this->assertNotAlreadyPosted('stock_movement', $sourcePublicId);
        }

        $this->periods->assertOpen($date);

        return DB::transaction(function () use ($data, $date, $amount, $sourcePublicId, $membershipId): JournalEntry {
            $entry = $this->journal->createManual([
                'entry_date' => $date,
                'description' => $data['description'] ?? 'Stock cost posting',
                'currency_id' => $data['currency_id'] ?? $this->defaultCurrencyId(),
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'accounting_period_id' => $this->periodIdFor($date),
                'source_type' => 'stock_movement',
                'source_public_id' => $sourcePublicId,
                'created_by_membership_id' => $membershipId,
                'lines' => [
                    [
                        'account_id' => $this->account('stock.debit.cost_of_sales')->id,
                        'debit' => $this->money->round($amount),
                        'description' => $data['description'] ?? 'Cost of sales',
                        'branch_id' => $data['branch_id'] ?? null,
                        'work_order_id' => $data['work_order_id'] ?? null,
                    ],
                    [
                        'account_id' => $this->account('stock.credit.inventory')->id,
                        'credit' => $this->money->round($amount),
                        'description' => $data['description'] ?? 'Inventory relief',
                        'branch_id' => $data['branch_id'] ?? null,
                        'work_order_id' => $data['work_order_id'] ?? null,
                    ],
                ],
            ]);

            return $this->journal->post($entry)->refresh();
        });
    }

    /**
     * Debit the expense and input VAT accounts, then credit cash, bank or the
     * supplier payable account as appropriate.
     */
    public function postExpense(Expense $expense, ?int $membershipId = null): JournalEntry
    {
        if ($expense->status !== 'PAID') {
            throw new ValidationFailedException('Only a paid expense can be posted to the ledger.');
        }

        $this->assertNotAlreadyPosted('expense', $expense->public_id);

        $date = $expense->paid_at ?? $this->clock->now();
        $this->periods->assertOpen($date);

        return DB::transaction(function () use ($expense, $date, $membershipId): JournalEntry {
            $method = strtoupper((string) $expense->payment_method);
            $creditKey = $expense->supplier_id !== null
                ? 'expense.credit.supplier_payable'
                : (str_contains($method, 'BANK') ? 'expense.credit.bank' : 'expense.credit.cash');

            $lines = [
                [
                    'account_id' => $this->account('expense.debit.expense')->id,
                    'debit' => $this->money->round($expense->amount),
                    'description' => $expense->description ?? "Expense {$expense->expense_number}",
                    'branch_id' => $expense->branch_id,
                    'supplier_id' => $expense->supplier_id,
                    'work_order_id' => $expense->work_order_id,
                ],
            ];

            if ($this->money->toBase($expense->tax_amount) > 0) {
                $lines[] = [
                    'account_id' => $this->account('expense.debit.input_vat')->id,
                    'debit' => $this->money->round($expense->tax_amount),
                    'description' => "Input VAT for {$expense->expense_number}",
                    'branch_id' => $expense->branch_id,
                    'supplier_id' => $expense->supplier_id,
                ];
            }

            $lines[] = [
                'account_id' => $this->account($creditKey)->id,
                'credit' => $this->money->round($expense->total),
                'description' => "Settlement of {$expense->expense_number}",
                'branch_id' => $expense->branch_id,
                'supplier_id' => $expense->supplier_id,
            ];

            $entry = $this->journal->createManual([
                'entry_date' => $date,
                'description' => "Posting of expense {$expense->expense_number}",
                'currency_id' => $expense->currency_id,
                'exchange_rate' => $expense->exchange_rate,
                'accounting_period_id' => $this->periodIdFor($date),
                'source_type' => 'expense',
                'source_public_id' => $expense->public_id,
                'created_by_membership_id' => $membershipId,
                'lines' => $lines,
            ]);

            return $this->journal->post($entry)->refresh();
        });
    }

    /**
     * Resolve a configured account code to the tenant's chart of accounts.
     */
    private function account(string $mappingKey): Account
    {
        $code = config("accounting.posting.{$mappingKey}");

        if (! is_string($code)) {
            throw new ValidationFailedException("No posting mapping configured for {$mappingKey}.");
        }

        /** @var Account|null $account */
        $account = Account::query()->where('code', $code)->first();

        if ($account === null) {
            throw new ValidationFailedException("Account {$code} for {$mappingKey} is not in the chart of accounts.");
        }

        if (! $account->is_postable) {
            throw new ValidationFailedException("Account {$code} is not postable.");
        }

        return $account;
    }

    private function defaultCurrencyId(): int
    {
        $currencyId = Currency::query()->orderBy('id')->value('id');

        if ($currencyId === null) {
            throw new ValidationFailedException('A currency is required to post a stock movement.');
        }

        return (int) $currencyId;
    }

    private function assertNotAlreadyPosted(string $sourceType, ?string $sourcePublicId): void
    {
        if ($sourcePublicId === null) {
            return;
        }

        $exists = JournalEntry::query()
            ->where('source_type', $sourceType)
            ->where('source_public_id', $sourcePublicId)
            ->exists();

        if ($exists) {
            throw new DuplicateOperationException("This {$sourceType} has already been posted.");
        }
    }

    private function periodIdFor(CarbonInterface|string $date): ?int
    {
        try {
            return $this->periods->current($date)->id;
        } catch (ValidationFailedException) {
            return null;
        }
    }
}
