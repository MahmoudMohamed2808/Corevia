<?php

namespace App\Services\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\CustomerInvoice;
use App\Models\CustomerPayment;
use App\Models\PaymentAllocation;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Illuminate\Support\Facades\DB;

class AllocationService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
    ) {}

    /**
     * Allocate part of a receipt to an invoice. Both rows are locked for the
     * duration of the transaction so two concurrent allocations cannot spend
     * the same money or overpay the same invoice.
     */
    public function allocate(
        CustomerPayment $payment,
        CustomerInvoice $invoice,
        float|int|string $amount,
    ): PaymentAllocation {
        $amount = round((float) $amount, 4);

        if ($amount <= 0) {
            throw new ValidationFailedException('An allocation amount must be positive.');
        }

        return DB::transaction(function () use ($payment, $invoice, $amount): PaymentAllocation {
            /** @var CustomerPayment $lockedPayment */
            $lockedPayment = CustomerPayment::query()
                ->whereKey($payment->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var CustomerInvoice $lockedInvoice */
            $lockedInvoice = CustomerInvoice::query()
                ->whereKey($invoice->id)
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertCompatible($lockedPayment, $lockedInvoice);

            if ($lockedPayment->status === PaymentStatus::Void) {
                throw new ValidationFailedException('A void payment cannot be allocated.');
            }

            if (in_array($lockedInvoice->status, [InvoiceStatus::Draft, InvoiceStatus::Void], true)) {
                throw new ValidationFailedException('Only an issued invoice can receive an allocation.');
            }

            if ($this->money->toBase($lockedPayment->unallocated_amount) < $this->money->toBase($amount)) {
                throw new ValidationFailedException('The payment does not have enough unallocated amount.');
            }

            if ($this->money->toBase($lockedInvoice->balance) < $this->money->toBase($amount)) {
                throw new ValidationFailedException('The allocation exceeds the invoice balance.');
            }

            $allocationId = DB::table('payment_allocations')->insertGetId([
                'tenant_id' => $lockedInvoice->tenant_id,
                'customer_payment_id' => $lockedPayment->id,
                'customer_invoice_id' => $lockedInvoice->id,
                'amount' => $this->money->round($amount),
                'created_at' => $this->clock->now(),
            ]);

            $lockedPayment->update([
                'unallocated_amount' => $this->money->round((float) $lockedPayment->unallocated_amount - $amount),
            ]);

            $newBalance = round((float) $lockedInvoice->balance - $amount, 4);
            $lockedInvoice->update([
                'paid_amount' => $this->money->round((float) $lockedInvoice->paid_amount + $amount),
                'balance' => $this->money->round($newBalance),
                'status' => $newBalance <= 0 ? InvoiceStatus::Paid : InvoiceStatus::PartiallyPaid,
            ]);

            /** @var PaymentAllocation $allocation */
            $allocation = PaymentAllocation::query()->findOrFail($allocationId);

            return $allocation;
        });
    }

    /**
     * Remove an allocation and restore both the receipt's available amount and
     * the invoice's balance under the same row locks.
     */
    public function deallocate(PaymentAllocation $allocation): void
    {
        DB::transaction(function () use ($allocation): void {
            /** @var CustomerPayment $payment */
            $payment = CustomerPayment::query()
                ->whereKey($allocation->customer_payment_id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var CustomerInvoice $invoice */
            $invoice = CustomerInvoice::query()
                ->whereKey($allocation->customer_invoice_id)
                ->lockForUpdate()
                ->firstOrFail();

            $amount = (float) $allocation->amount;

            $payment->update([
                'unallocated_amount' => $this->money->round((float) $payment->unallocated_amount + $amount),
            ]);

            $newPaidAmount = round(max(0.0, (float) $invoice->paid_amount - $amount), 4);
            $newBalance = round((float) $invoice->balance + $amount, 4);
            $invoice->update([
                'paid_amount' => $this->money->round($newPaidAmount),
                'balance' => $this->money->round($newBalance),
                'status' => in_array($invoice->status, [InvoiceStatus::Paid, InvoiceStatus::PartiallyPaid], true)
                    ? ($newPaidAmount <= 0 ? InvoiceStatus::Issued : InvoiceStatus::PartiallyPaid)
                    : $invoice->status,
            ]);

            $allocation->delete();
        });
    }

    private function assertCompatible(CustomerPayment $payment, CustomerInvoice $invoice): void
    {
        if ($payment->tenant_id !== $invoice->tenant_id) {
            throw new TenantMismatchException('The payment and invoice must belong to the same company.');
        }

        if ($payment->customer_id !== $invoice->customer_id) {
            throw new ValidationFailedException('The payment and invoice must belong to the same customer.');
        }
    }
}
