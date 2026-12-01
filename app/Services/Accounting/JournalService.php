<?php

namespace App\Services\Accounting;

use App\Enums\JournalStatus;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\UnbalancedEntryException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Account;
use App\Models\Currency;
use App\Models\JournalEntry;
use App\Services\Organization\DocumentNumberService;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class JournalService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
        protected DocumentNumberService $documentNumbers,
        protected PeriodService $periods,
    ) {}

    /**
     * Create a draft manual journal entry. Totals are derived from the lines
     * and must balance before the entry is stored.
     *
     * @param  array{entry_date?: CarbonInterface|string|null, description: string, currency_id?: int|null, exchange_rate?: float|int|string, accounting_period_id?: int|null, source_type?: string, source_public_id?: string|null, created_by_membership_id?: int|null, entry_number?: string|null, lines: array<int, array{account_id: int, debit?: float|int|string, credit?: float|int|string, description?: string|null, branch_id?: int|null, cost_center_id?: int|null, customer_id?: int|null, supplier_id?: int|null, work_order_id?: int|null}>}  $data
     */
    public function createManual(array $data): JournalEntry
    {
        if ($data['lines'] === []) {
            throw new ValidationFailedException('A journal entry needs at least one line.');
        }

        $entryDate = $data['entry_date'] ?? $this->clock->today();
        $totalDebit = 0.0;
        $totalCredit = 0.0;

        foreach ($data['lines'] as $line) {
            $debit = round((float) ($line['debit'] ?? 0), 4);
            $credit = round((float) ($line['credit'] ?? 0), 4);

            if (($debit > 0) === ($credit > 0)) {
                throw new ValidationFailedException('Each journal line must be either a debit or a credit.');
            }

            /** @var Account|null $account */
            $account = Account::query()->find($line['account_id']);

            if ($account === null || ! $account->is_postable) {
                throw new ValidationFailedException('Journal lines must reference a postable account.');
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if ($this->money->toBase($totalDebit) !== $this->money->toBase($totalCredit)) {
            throw new UnbalancedEntryException('Journal entry debits and credits must balance.');
        }

        return DB::transaction(function () use ($data, $entryDate, $totalDebit, $totalCredit): JournalEntry {
            $currencyId = $data['currency_id'] ?? Currency::query()->orderBy('id')->value('id');

            if ($currencyId === null) {
                throw new ValidationFailedException('A currency is required to create a journal entry.');
            }

            /** @var JournalEntry $entry */
            $entry = JournalEntry::query()->create([
                'entry_number' => $data['entry_number'] ?? $this->nextEntryNumber(),
                'entry_date' => $entryDate,
                'accounting_period_id' => $data['accounting_period_id'] ?? null,
                'source_type' => $data['source_type'] ?? 'MANUAL',
                'source_public_id' => $data['source_public_id'] ?? null,
                'description' => $data['description'],
                'total_debit' => $this->money->round($totalDebit),
                'total_credit' => $this->money->round($totalCredit),
                'currency_id' => $currencyId,
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'status' => JournalStatus::Draft,
                'created_by_membership_id' => $data['created_by_membership_id'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            foreach ($data['lines'] as $index => $line) {
                // Journal line tables only have created_at, so insert without
                // Eloquent's automatic updated_at timestamp.
                DB::table('journal_entry_lines')->insert([
                    'tenant_id' => $entry->tenant_id,
                    'journal_entry_id' => $entry->id,
                    'line_number' => $index + 1,
                    'account_id' => $line['account_id'],
                    'debit_amount' => $this->money->round($line['debit'] ?? 0),
                    'credit_amount' => $this->money->round($line['credit'] ?? 0),
                    'description' => $line['description'] ?? null,
                    'branch_id' => $line['branch_id'] ?? null,
                    'cost_center_id' => $line['cost_center_id'] ?? null,
                    'customer_id' => $line['customer_id'] ?? null,
                    'supplier_id' => $line['supplier_id'] ?? null,
                    'work_order_id' => $line['work_order_id'] ?? null,
                    'created_at' => $this->clock->now(),
                ]);
            }

            $this->assertBalanced($entry->refresh());

            return $entry->refresh();
        });
    }

    public function post(JournalEntry $entry): JournalEntry
    {
        if ($entry->status !== JournalStatus::Draft) {
            throw new InvalidTransitionException("Cannot post a journal entry in status {$entry->status->value}.");
        }

        $this->assertBalanced($entry);
        $this->periods->assertOpen($entry->entry_date);

        return DB::transaction(function () use ($entry): JournalEntry {
            $entry->status = JournalStatus::Posted;
            $entry->posted_at = $this->clock->now();
            $entry->save();

            return $entry->refresh();
        });
    }

    /**
     * Post a mirror image of the entry and mark the original as reversed.
     */
    public function reverse(JournalEntry $entry, ?string $reason = null): JournalEntry
    {
        if ($entry->status !== JournalStatus::Posted) {
            throw new InvalidTransitionException('Only a posted journal entry can be reversed.');
        }

        return DB::transaction(function () use ($entry, $reason): JournalEntry {
            $lines = $entry->lines()->get()->map(fn ($line): array => [
                'account_id' => $line->account_id,
                'debit' => $line->credit_amount,
                'credit' => $line->debit_amount,
                'description' => $line->description,
                'branch_id' => $line->branch_id,
                'cost_center_id' => $line->cost_center_id,
                'customer_id' => $line->customer_id,
                'supplier_id' => $line->supplier_id,
                'work_order_id' => $line->work_order_id,
            ])->all();

            $reversal = $this->createManual([
                'entry_date' => $this->clock->today(),
                'description' => $reason ?? "Reversal of {$entry->entry_number}",
                'currency_id' => $entry->currency_id,
                'exchange_rate' => $entry->exchange_rate,
                'accounting_period_id' => $entry->accounting_period_id,
                'source_type' => 'REVERSAL',
                'source_public_id' => $entry->public_id,
                'lines' => $lines,
            ]);

            $reversal->reversal_of_entry_id = $entry->id;
            $reversal->save();

            $this->post($reversal);

            $entry->status = JournalStatus::Reversed;
            $entry->save();

            return $reversal->refresh();
        });
    }

    public function assertBalanced(JournalEntry $entry): void
    {
        $lines = $entry->lines()->get(['debit_amount', 'credit_amount']);

        $debit = 0.0;
        $credit = 0.0;

        foreach ($lines as $line) {
            $debit += (float) $line->debit_amount;
            $credit += (float) $line->credit_amount;
        }

        if ($lines->isEmpty() || $this->money->toBase($debit) !== $this->money->toBase($credit)) {
            throw new UnbalancedEntryException("Journal entry {$entry->entry_number} is not balanced.");
        }
    }

    private function nextEntryNumber(): string
    {
        try {
            return $this->documentNumbers->next('journal_entry');
        } catch (ModelNotFoundException) {
            // Companies without a configured journal sequence still need to
            // be able to record entries.
            return 'JE-'.(string) Str::ulid();
        }
    }
}
