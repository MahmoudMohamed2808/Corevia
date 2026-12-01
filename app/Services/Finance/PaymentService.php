<?php

namespace App\Services\Finance;

use App\Enums\PaymentStatus;
use App\Events\PaymentRecorded;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\CustomerPayment;
use App\Services\Organization\DocumentNumberService;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
        protected DocumentNumberService $documentNumbers,
    ) {}

    /**
     * Record a receipt as a draft with its full amount still unallocated.
     * The receipt number is allocated here so it stays inside this transaction.
     *
     * @param  array{customer_id: int, currency_id: int, amount: float|int|string, branch_id?: int|null, method?: string, reference?: string|null, exchange_rate?: float|int|string, received_at?: CarbonInterface|string|null, notes?: string|null, created_by_membership_id?: int|null}  $attributes
     */
    public function record(array $attributes): CustomerPayment
    {
        if (! isset($attributes['customer_id'], $attributes['currency_id'], $attributes['amount'])) {
            throw new ValidationFailedException('A customer, currency and amount are required to record a payment.');
        }

        $amount = round((float) $attributes['amount'], 4);

        if ($amount <= 0) {
            throw new ValidationFailedException('A payment amount must be positive.');
        }

        return DB::transaction(function () use ($attributes, $amount): CustomerPayment {
            /** @var CustomerPayment $payment */
            $payment = CustomerPayment::query()->create([
                'payment_number' => $this->nextReceiptNumber(),
                'customer_id' => $attributes['customer_id'],
                'currency_id' => $attributes['currency_id'],
                'branch_id' => $attributes['branch_id'] ?? null,
                'amount' => $this->money->round($amount),
                'base_amount' => $this->money->round($amount * (float) ($attributes['exchange_rate'] ?? 1)),
                'unallocated_amount' => $this->money->round($amount),
                'exchange_rate' => $attributes['exchange_rate'] ?? 1,
                'method' => $attributes['method'] ?? 'CASH',
                'reference' => $attributes['reference'] ?? null,
                'received_at' => $attributes['received_at'] ?? $this->clock->now(),
                'status' => PaymentStatus::Draft,
                'notes' => $attributes['notes'] ?? null,
                'created_by_membership_id' => $attributes['created_by_membership_id'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new PaymentRecorded($payment)));

            return $payment;
        });
    }

    public function post(CustomerPayment $payment): CustomerPayment
    {
        if ($payment->status !== PaymentStatus::Draft) {
            throw new InvalidTransitionException("Cannot post a payment in status {$payment->status->value}.");
        }

        return DB::transaction(function () use ($payment): CustomerPayment {
            $payment->status = PaymentStatus::Posted;
            $payment->save();

            return $payment->refresh();
        });
    }

    public function void(CustomerPayment $payment): CustomerPayment
    {
        if ($payment->status !== PaymentStatus::Draft) {
            throw new InvalidTransitionException("Cannot void a payment in status {$payment->status->value}.");
        }

        if ($payment->allocations()->exists()) {
            throw new ValidationFailedException('Deallocate a payment before voiding it.');
        }

        return DB::transaction(function () use ($payment): CustomerPayment {
            $payment->status = PaymentStatus::Void;
            $payment->unallocated_amount = 0;
            $payment->save();

            return $payment->refresh();
        });
    }

    private function nextReceiptNumber(): string
    {
        try {
            return $this->documentNumbers->next('receipt');
        } catch (ModelNotFoundException) {
            return 'RCP-'.(string) Str::ulid();
        }
    }
}
