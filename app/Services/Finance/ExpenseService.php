<?php

namespace App\Services\Finance;

use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Expense;
use App\Services\Organization\DocumentNumberService;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ExpenseService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
        protected DocumentNumberService $documentNumbers,
    ) {}

    /**
     * Record an expense as a draft, allocating its document number inside
     * this transaction.
     *
     * @param  array{branch_id: int, currency_id: int, amount: float|int|string, expense_category_id?: int|null, supplier_id?: int|null, work_order_id?: int|null, tax_amount?: float|int|string, exchange_rate?: float|int|string, description?: string|null, payment_method?: string|null, receipt_attachment_id?: int|null, created_by_membership_id?: int|null}  $attributes
     */
    public function create(array $attributes): Expense
    {
        if (! isset($attributes['branch_id'], $attributes['currency_id'], $attributes['amount'])) {
            throw new ValidationFailedException('A branch, currency and amount are required to create an expense.');
        }

        $amount = round((float) $attributes['amount'], 4);
        $taxAmount = round((float) ($attributes['tax_amount'] ?? 0), 4);

        if ($amount < 0 || $taxAmount < 0) {
            throw new ValidationFailedException('Expense amounts cannot be negative.');
        }

        return DB::transaction(function () use ($attributes, $amount, $taxAmount): Expense {
            /** @var Expense $expense */
            $expense = Expense::query()->create([
                'expense_number' => $this->nextExpenseNumber(),
                'branch_id' => $attributes['branch_id'],
                'currency_id' => $attributes['currency_id'],
                'expense_category_id' => $attributes['expense_category_id'] ?? null,
                'supplier_id' => $attributes['supplier_id'] ?? null,
                'work_order_id' => $attributes['work_order_id'] ?? null,
                'amount' => $this->money->round($amount),
                'tax_amount' => $this->money->round($taxAmount),
                'total' => $this->money->round($amount + $taxAmount),
                'exchange_rate' => $attributes['exchange_rate'] ?? 1,
                'description' => $attributes['description'] ?? null,
                'payment_method' => $attributes['payment_method'] ?? 'CASH',
                'receipt_attachment_id' => $attributes['receipt_attachment_id'] ?? null,
                'status' => 'DRAFT',
                'created_by_membership_id' => $attributes['created_by_membership_id'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            return $expense;
        });
    }

    public function approve(Expense $expense, ?int $membershipId = null): Expense
    {
        if ($expense->status !== 'DRAFT') {
            throw new InvalidTransitionException("Cannot approve an expense in status {$expense->status}.");
        }

        return DB::transaction(function () use ($expense, $membershipId): Expense {
            $expense->status = 'APPROVED';
            $expense->approved_at = $this->clock->now();
            $expense->approved_by_membership_id = $membershipId;
            $expense->save();

            return $expense->refresh();
        });
    }

    public function pay(Expense $expense, ?string $method = null, ?int $membershipId = null): Expense
    {
        if ($expense->status !== 'APPROVED') {
            throw new InvalidTransitionException("Cannot pay an expense in status {$expense->status}.");
        }

        return DB::transaction(function () use ($expense, $method, $membershipId): Expense {
            $expense->status = 'PAID';
            $expense->paid_at = $this->clock->now();
            $expense->payment_method = $method ?? $expense->payment_method ?? 'CASH';

            if ($membershipId !== null) {
                $expense->approved_by_membership_id ??= $membershipId;
            }

            $expense->save();

            return $expense->refresh();
        });
    }

    private function nextExpenseNumber(): string
    {
        try {
            return $this->documentNumbers->next('expense');
        } catch (ModelNotFoundException) {
            return 'EXP-'.(string) Str::ulid();
        }
    }
}
