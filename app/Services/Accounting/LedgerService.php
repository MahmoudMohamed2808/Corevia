<?php

namespace App\Services\Accounting;

use App\Enums\InvoiceStatus;
use App\Enums\JournalStatus;
use App\Models\Account;
use App\Models\CustomerInvoice;
use App\Models\JournalEntryLine;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class LedgerService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
    ) {}

    /**
     * A posted-entry statement for one account with a running balance in the
     * account's normal direction.
     *
     * @return array{account: array{id: int, code: string, name: string}, opening_balance: string, lines: array<int, array{entry_id: int, entry_number: string, entry_date: string, description: string, debit: string, credit: string, balance: string}>, closing_balance: string}
     */
    public function accountStatement(
        Account $account,
        CarbonInterface|string|null $from = null,
        CarbonInterface|string|null $to = null,
    ): array {
        $fromDate = $from === null ? null : CarbonImmutable::parse($from)->startOfDay();
        $toDate = $to === null ? null : CarbonImmutable::parse($to)->endOfDay();
        $direction = $account->normal_balance === 'CREDIT' ? -1 : 1;

        $postedLines = $this->postedLines($account)
            ->when($fromDate !== null, fn (Builder $query): Builder => $query->where('journal_entries.entry_date', '>=', $fromDate->toDateString()))
            ->when($toDate !== null, fn (Builder $query): Builder => $query->where('journal_entries.entry_date', '<=', $toDate->toDateString()));

        $rows = [];
        $runningBalance = 0.0;

        foreach ($postedLines->orderBy('journal_entries.entry_date')->orderBy('journal_entries.id')->orderBy('journal_entry_lines.line_number')->get() as $line) {
            $debit = (float) $line->debit_amount;
            $credit = (float) $line->credit_amount;
            $runningBalance += ($debit - $credit) * $direction;

            $rows[] = [
                'entry_id' => (int) $line->journal_entry_id,
                'entry_number' => (string) $line->entry_number,
                'entry_date' => (string) $line->entry_date,
                'description' => (string) ($line->line_description ?? $line->entry_description ?? ''),
                'debit' => $this->money->round($debit),
                'credit' => $this->money->round($credit),
                'balance' => $this->money->round($runningBalance),
            ];
        }

        $opening = 0.0;

        if ($fromDate !== null) {
            $opening = (float) ($this->postedLines($account)
                ->where('journal_entries.entry_date', '<', $fromDate->toDateString())
                ->sum(DB::raw('journal_entry_lines.debit_amount - journal_entry_lines.credit_amount'))) * $direction;
        }

        foreach ($rows as &$row) {
            $row['balance'] = $this->money->round($opening + (float) $row['balance']);
        }
        unset($row);

        return [
            'account' => [
                'id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
            ],
            'opening_balance' => $this->money->round($opening),
            'lines' => $rows,
            'closing_balance' => $this->money->round($opening + $runningBalance),
        ];
    }

    /**
     * Debit and credit totals per postable account for posted entries up to a
     * given date.
     *
     * @return array{as_of: string|null, accounts: array<int, array{account_id: int, code: string, name: string, debit: string, credit: string}>, total_debit: string, total_credit: string}
     */
    public function trialBalance(CarbonInterface|string|null $asOf = null): array
    {
        $asOfDate = $asOf === null ? null : CarbonImmutable::parse($asOf)->endOfDay();
        $rows = [];
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach (Account::query()->where('is_postable', true)->orderBy('code')->get() as $account) {
            $totals = $this->postedLines($account)
                ->when($asOfDate !== null, fn (Builder $query): Builder => $query->where('journal_entries.entry_date', '<=', $asOfDate->toDateString()))
                ->select([])
                ->selectRaw('COALESCE(SUM(journal_entry_lines.debit_amount), 0) as debit, COALESCE(SUM(journal_entry_lines.credit_amount), 0) as credit')
                ->first();

            $debit = (float) ($totals->debit ?? 0);
            $credit = (float) ($totals->credit ?? 0);

            if ($this->money->toBase($debit) === 0 && $this->money->toBase($credit) === 0) {
                continue;
            }

            $rows[] = [
                'account_id' => $account->id,
                'code' => $account->code,
                'name' => $account->name,
                'debit' => $this->money->round($debit),
                'credit' => $this->money->round($credit),
            ];
            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        return [
            'as_of' => $asOfDate?->toDateString(),
            'accounts' => $rows,
            'total_debit' => $this->money->round($totalDebit),
            'total_credit' => $this->money->round($totalCredit),
        ];
    }

    /**
     * Receivables ageing by days past the invoice due date.
     *
     * @return array{as_of: string, buckets: array<string, array{count: int, amount: string}>, total: string}
     */
    public function aging(CarbonInterface|string|null $asOf = null): array
    {
        $asOfDate = $asOf === null ? $this->clock->today() : CarbonImmutable::parse($asOf)->startOfDay();
        $buckets = [
            'current' => ['count' => 0, 'amount' => 0.0],
            '1_30' => ['count' => 0, 'amount' => 0.0],
            '31_60' => ['count' => 0, 'amount' => 0.0],
            '61_90' => ['count' => 0, 'amount' => 0.0],
            'over_90' => ['count' => 0, 'amount' => 0.0],
        ];

        $invoices = CustomerInvoice::query()
            ->whereNotIn('status', [InvoiceStatus::Draft, InvoiceStatus::Void])
            ->where('balance', '>', 0)
            ->get(['due_date', 'issue_date', 'balance']);

        foreach ($invoices as $invoice) {
            $dueDate = $invoice->due_date ?? $invoice->issue_date;
            $daysOverdue = $dueDate === null || $dueDate->greaterThanOrEqualTo($asOfDate)
                ? 0
                : $asOfDate->diffInDays($dueDate);
            $key = match (true) {
                $daysOverdue <= 0 => 'current',
                $daysOverdue <= 30 => '1_30',
                $daysOverdue <= 60 => '31_60',
                $daysOverdue <= 90 => '61_90',
                default => 'over_90',
            };

            $buckets[$key]['count']++;
            $buckets[$key]['amount'] += (float) $invoice->balance;
        }

        $total = 0.0;

        foreach ($buckets as $key => $bucket) {
            $total += $bucket['amount'];
            $buckets[$key]['amount'] = $this->money->round($bucket['amount']);
        }

        return [
            'as_of' => $asOfDate->toDateString(),
            'buckets' => $buckets,
            'total' => $this->money->round($total),
        ];
    }

    /**
     * Base query over lines belonging to posted entries for a single account.
     */
    private function postedLines(Account $account): Builder
    {
        /** @var Builder $query */
        $query = JournalEntryLine::query()
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_entry_lines.journal_entry_id')
            ->where('journal_entry_lines.account_id', $account->id)
            ->where('journal_entries.status', JournalStatus::Posted->value)
            ->select([
                'journal_entry_lines.id as line_id',
                'journal_entry_lines.journal_entry_id',
                'journal_entry_lines.line_number',
                'journal_entry_lines.debit_amount',
                'journal_entry_lines.credit_amount',
                'journal_entry_lines.description as line_description',
                'journal_entries.entry_number',
                'journal_entries.entry_date',
                'journal_entries.description as entry_description',
            ]);

        return $query;
    }
}
