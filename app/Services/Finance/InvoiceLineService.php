<?php

namespace App\Services\Finance;

use App\Enums\InvoiceStatus;
use App\Exceptions\Domain\InvoiceImmutableException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\CustomerInvoice;
use App\Models\CustomerInvoiceLine;
use App\Models\Product;
use App\Models\Service;
use App\Models\TaxRate;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class InvoiceLineService
{
    public function __construct(
        protected ClockService $clock,
        protected TaxService $taxes,
        protected InvoiceService $invoices,
    ) {}

    /**
     * Add a billable service line and snapshot the tax that applied at the
     * moment the line was created.
     *
     * @param  array{quantity?: float|int|string, unit_price?: float|int|string|null, description?: string|null, discount_amount?: float|int|string, tax_rate_id?: int|null, sort_order?: int}  $attributes
     */
    public function addService(CustomerInvoice $invoice, Service|int $service, array $attributes = []): CustomerInvoiceLine
    {
        $this->assertEditable($invoice);

        $service = $service instanceof Service
            ? $service
            : Service::query()->findOrFail($service);
        $taxRateId = $attributes['tax_rate_id'] ?? $service->tax_rate_id;
        $taxRate = $this->taxes->resolve(
            $taxRateId === null ? null : (int) $taxRateId,
            $invoice->issue_date,
        );

        $quantity = $attributes['quantity'] ?? 1;
        $unitPrice = $attributes['unit_price'] ?? $service->base_price;
        $discount = $attributes['discount_amount'] ?? 0;
        $computed = $this->taxes->computeLine($quantity, $unitPrice, $discount, $taxRate);

        $line = $this->insertLine([
            'tenant_id' => $invoice->tenant_id,
            'customer_invoice_id' => $invoice->id,
            'line_type' => 'SERVICE',
            'service_id' => $service->id,
            'description' => $attributes['description'] ?? $service->name,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => $discount,
            'tax_rate_id' => $computed['tax_rate_id'],
            'tax_percent' => $computed['tax_percent'],
            'tax_amount' => $computed['tax'],
            'line_total' => $computed['total'],
            'tax_code' => $computed['tax_code'],
            'sort_order' => $attributes['sort_order'] ?? $invoice->lines()->count(),
        ]);

        $this->invoices->recalculate($invoice);

        return $line;
    }

    /**
     * Add a billable part line and snapshot the tax that applied at the moment
     * the line was created.
     *
     * @param  array{quantity?: float|int|string, unit_price?: float|int|string|null, description?: string|null, discount_amount?: float|int|string, tax_rate_id?: int|null, sort_order?: int}  $attributes
     */
    public function addPart(CustomerInvoice $invoice, Product|int $product, array $attributes = []): CustomerInvoiceLine
    {
        $this->assertEditable($invoice);

        $product = $product instanceof Product
            ? $product
            : Product::query()->findOrFail($product);
        $taxRate = $this->taxes->resolve(
            isset($attributes['tax_rate_id']) ? (int) $attributes['tax_rate_id'] : null,
            $invoice->issue_date,
        );

        $quantity = $attributes['quantity'] ?? 1;
        $unitPrice = $attributes['unit_price'] ?? $product->selling_price;
        $discount = $attributes['discount_amount'] ?? 0;
        $computed = $this->taxes->computeLine($quantity, $unitPrice, $discount, $taxRate);

        $line = $this->insertLine([
            'tenant_id' => $invoice->tenant_id,
            'customer_invoice_id' => $invoice->id,
            'line_type' => 'PART',
            'product_id' => $product->id,
            'description' => $attributes['description'] ?? $product->name,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'discount_amount' => $discount,
            'tax_rate_id' => $computed['tax_rate_id'],
            'tax_percent' => $computed['tax_percent'],
            'tax_amount' => $computed['tax'],
            'line_total' => $computed['total'],
            'tax_code' => $computed['tax_code'],
            'sort_order' => $attributes['sort_order'] ?? $invoice->lines()->count(),
        ]);

        $this->invoices->recalculate($invoice);

        return $line;
    }

    /**
     * Add a negative ("DISCOUNT") line representing an invoice-level discount.
     */
    public function addDiscount(
        CustomerInvoice $invoice,
        float|int|string $amount,
        ?string $description = null,
    ): CustomerInvoiceLine {
        $this->assertEditable($invoice);

        $amount = round((float) $amount, 4);

        if ($amount <= 0) {
            throw new ValidationFailedException('A discount amount must be positive.');
        }

        $billableTotal = (float) $invoice->lines()
            ->where('line_type', '!=', 'DISCOUNT')
            ->sum('line_total');

        if ($amount > $billableTotal) {
            throw new ValidationFailedException('A discount cannot exceed the billable invoice total.');
        }

        $line = $this->insertLine([
            'tenant_id' => $invoice->tenant_id,
            'customer_invoice_id' => $invoice->id,
            'line_type' => 'DISCOUNT',
            'description' => $description ?? 'Discount',
            'quantity' => 1,
            'unit_price' => 0,
            'discount_amount' => $amount,
            'tax_rate_id' => null,
            'tax_percent' => 0,
            'tax_amount' => 0,
            'line_total' => -$amount,
            'tax_code' => null,
            'sort_order' => $invoice->lines()->count(),
        ]);

        $this->invoices->recalculate($invoice);

        return $line;
    }

    /**
     * Re-snapshot the tax fields on a single line without changing its price.
     */
    public function snapshotTax(CustomerInvoiceLine $line, ?TaxRate $taxRate = null): CustomerInvoiceLine
    {
        /** @var CustomerInvoice $invoice */
        $invoice = $line->invoice()->firstOrFail();
        $this->assertEditable($invoice);

        if ($line->line_type === 'DISCOUNT') {
            throw new ValidationFailedException('Discount lines do not carry tax snapshots.');
        }

        $taxRate ??= $this->taxes->resolve(
            $line->tax_rate_id === null ? null : (int) $line->tax_rate_id,
            $invoice->issue_date,
        );
        $computed = $this->taxes->computeLine(
            $line->quantity,
            $line->unit_price,
            $line->discount_amount,
            $taxRate,
        );

        DB::table('customer_invoice_lines')
            ->where('id', $line->id)
            ->update([
                'tax_rate_id' => $computed['tax_rate_id'],
                'tax_percent' => $computed['tax_percent'],
                'tax_amount' => $computed['tax'],
                'line_total' => $computed['total'],
                'tax_code' => $computed['tax_code'],
            ]);

        $this->invoices->recalculate($invoice);

        return $line->refresh();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function insertLine(array $values): CustomerInvoiceLine
    {
        // Line tables only have a created_at column, so insert without
        // Eloquent's automatic updated_at timestamp.
        $values['created_at'] = $this->clock->now();
        $lineId = DB::table('customer_invoice_lines')->insertGetId($values);

        /** @var CustomerInvoiceLine $line */
        $line = CustomerInvoiceLine::query()->findOrFail($lineId);

        return $line;
    }

    private function assertEditable(CustomerInvoice $invoice): void
    {
        if ($invoice->status !== InvoiceStatus::Draft) {
            throw new InvoiceImmutableException('Invoice lines can only be changed while the invoice is a draft.');
        }
    }
}
