<?php

namespace App\Services\Purchasing;

use App\Events\SupplierInvoiceCreated;
use App\Events\SupplierInvoicePosted;
use App\Events\SupplierInvoiceVoided;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\InvoiceImmutableException;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SupplierInvoiceService
{
    public function __construct(
        protected ClockService $clock,
    ) {}

    /**
     * @param  array{
     *     supplier_id: int,
     *     supplier_invoice_number: string,
     *     currency_id: int,
     *     items: array<int, array{
     *         product_id?: int|null,
     *         description: string,
     *         quantity?: float,
     *         unit_cost?: float,
     *         tax_percent?: float,
     *         purchase_order_item_id?: int|null
     *     }>,
     *     purchase_order_id?: int|null,
     *     goods_receipt_id?: int|null,
     *     exchange_rate?: float,
     *     issue_date?: CarbonImmutable|string|null,
     *     due_date?: CarbonImmutable|string|null,
     *     notes?: string|null
     * }  $data
     */
    public function create(array $data): SupplierInvoice
    {
        /** @var SupplierInvoice $invoice */
        $invoice = DB::transaction(function () use ($data): SupplierInvoice {
            $subtotal = 0.0;
            $taxTotal = 0.0;

            foreach ($data['items'] as $item) {
                $base = (float) ($item['quantity'] ?? 1) * (float) ($item['unit_cost'] ?? 0);
                $taxTotal += round($base * (float) ($item['tax_percent'] ?? 0) / 100, 4);
                $subtotal += $base;
            }

            $total = round($subtotal + $taxTotal, 4);

            /** @var SupplierInvoice $invoice */
            $invoice = SupplierInvoice::query()->create([
                'supplier_id' => (int) $data['supplier_id'],
                'purchase_order_id' => $data['purchase_order_id'] ?? null,
                'goods_receipt_id' => $data['goods_receipt_id'] ?? null,
                'supplier_invoice_number' => (string) $data['supplier_invoice_number'],
                'currency_id' => (int) $data['currency_id'],
                'exchange_rate' => (float) ($data['exchange_rate'] ?? 1),
                'issue_date' => $data['issue_date'] ?? $this->clock->today()->toDateString(),
                'due_date' => $data['due_date'] ?? null,
                'subtotal' => round($subtotal, 4),
                'tax_total' => round($taxTotal, 4),
                'total' => $total,
                'paid_amount' => 0,
                'balance' => $total,
                'status' => 'DRAFT',
                'match_status' => 'PENDING',
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($data['items'] as $item) {
                $base = (float) ($item['quantity'] ?? 1) * (float) ($item['unit_cost'] ?? 0);
                $tax = round($base * (float) ($item['tax_percent'] ?? 0) / 100, 4);

                SupplierInvoiceItem::query()->create([
                    'supplier_invoice_id' => $invoice->id,
                    'purchase_order_item_id' => $item['purchase_order_item_id'] ?? null,
                    'product_id' => $item['product_id'] ?? null,
                    'description' => (string) $item['description'],
                    'quantity' => (float) ($item['quantity'] ?? 1),
                    'unit_cost' => (float) ($item['unit_cost'] ?? 0),
                    'tax_percent' => (float) ($item['tax_percent'] ?? 0),
                    'tax_amount' => $tax,
                    'line_total' => round($base + $tax, 4),
                ]);
            }

            DB::afterCommit(function () use ($invoice): void {
                event(new SupplierInvoiceCreated($invoice));
            });

            return $invoice;
        });

        return $invoice;
    }

    public function post(SupplierInvoice $invoice): SupplierInvoice
    {
        if ($invoice->status !== 'DRAFT') {
            throw new InvalidTransitionException("Cannot post a supplier invoice in status {$invoice->status}.");
        }

        DB::transaction(function () use ($invoice): void {
            $invoice->status = 'POSTED';
            $invoice->posted_at = $this->clock->now();
            $invoice->save();

            DB::afterCommit(function () use ($invoice): void {
                event(new SupplierInvoicePosted($invoice));
            });
        });

        return $invoice;
    }

    public function void(SupplierInvoice $invoice): SupplierInvoice
    {
        if (! in_array($invoice->status, ['DRAFT', 'POSTED'], true)) {
            throw new InvalidTransitionException("Cannot void a supplier invoice in status {$invoice->status}.");
        }

        if ((float) $invoice->paid_amount > 0) {
            throw new InvoiceImmutableException('A partially paid supplier invoice cannot be voided.');
        }

        DB::transaction(function () use ($invoice): void {
            $invoice->status = 'VOID';
            $invoice->save();

            DB::afterCommit(function () use ($invoice): void {
                event(new SupplierInvoiceVoided($invoice));
            });
        });

        return $invoice;
    }
}
