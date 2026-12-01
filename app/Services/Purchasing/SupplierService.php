<?php

namespace App\Services\Purchasing;

use App\Events\SupplierBlocked;
use App\Events\SupplierCreated;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SupplierService
{
    /**
     * @param  array{
     *     code: string,
     *     name: string,
     *     legal_name?: string|null,
     *     tax_registration_number?: string|null,
     *     currency_id?: int|null,
     *     payment_terms_days?: int,
     *     phone?: string|null,
     *     email?: string|null,
     *     address?: string|null,
     *     notes?: string|null
     * }  $data
     */
    public function create(array $data): Supplier
    {
        /** @var Supplier $supplier */
        $supplier = DB::transaction(function () use ($data): Supplier {
            /** @var Supplier $supplier */
            $supplier = Supplier::query()->create([
                'code' => (string) $data['code'],
                'name' => (string) $data['name'],
                'legal_name' => $data['legal_name'] ?? null,
                'tax_registration_number' => $data['tax_registration_number'] ?? null,
                'currency_id' => $data['currency_id'] ?? null,
                'payment_terms_days' => (int) ($data['payment_terms_days'] ?? 0),
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'address' => $data['address'] ?? null,
                'status' => 'ACTIVE',
                'notes' => $data['notes'] ?? null,
            ]);

            DB::afterCommit(function () use ($supplier): void {
                event(new SupplierCreated($supplier));
            });

            return $supplier;
        });

        return $supplier;
    }

    public function block(Supplier $supplier, ?string $reason = null): Supplier
    {
        if ($supplier->status === 'BLOCKED') {
            throw new DuplicateOperationException("Supplier {$supplier->code} is already blocked.");
        }

        DB::transaction(function () use ($supplier, $reason): void {
            $supplier->status = 'BLOCKED';

            if ($reason !== null && $reason !== '') {
                $supplier->notes = trim(($supplier->notes ?? '')."\nBlocked: {$reason}");
            }

            $supplier->save();

            DB::afterCommit(function () use ($supplier): void {
                event(new SupplierBlocked($supplier));
            });
        });

        return $supplier;
    }

    /**
     * @return array{
     *     invoices: Collection<int, SupplierInvoice>,
     *     payments: Collection<int, SupplierPayment>,
     *     total_invoiced: float,
     *     total_paid: float,
     *     balance: float
     * }
     */
    public function statement(Supplier $supplier): array
    {
        $invoices = $supplier->invoices()->where('status', '!=', 'VOID')->orderBy('issue_date')->get();
        $payments = $supplier->payments()->orderBy('paid_at')->get();

        $totalInvoiced = (float) $invoices->sum('total');
        $totalPaid = (float) $payments->sum('amount');

        return [
            'invoices' => $invoices,
            'payments' => $payments,
            'total_invoiced' => round($totalInvoiced, 4),
            'total_paid' => round($totalPaid, 4),
            'balance' => round($totalInvoiced - $totalPaid, 4),
        ];
    }
}
