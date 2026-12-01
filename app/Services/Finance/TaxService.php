<?php

namespace App\Services\Finance;

use App\Exceptions\Domain\ValidationFailedException;
use App\Models\CustomerInvoice;
use App\Models\TaxRate;
use App\Services\Support\ClockService;
use App\Services\Support\MoneyService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class TaxService
{
    public function __construct(
        protected ClockService $clock,
        protected MoneyService $money,
    ) {}

    /**
     * Resolve an explicitly requested rate, or the tenant's active default rate
     * in effect on the given date.
     */
    public function resolve(?int $taxRateId = null, CarbonInterface|string|null $on = null): ?TaxRate
    {
        $date = $on === null ? $this->clock->today() : CarbonImmutable::parse($on);

        if ($taxRateId !== null) {
            /** @var TaxRate|null $rate */
            $rate = TaxRate::query()->find($taxRateId);

            if ($rate === null) {
                throw new ValidationFailedException("Unknown tax rate: {$taxRateId}.");
            }

            if (! $rate->is_active || ! $this->isEffective($rate, $date)) {
                throw new ValidationFailedException("Tax rate {$rate->code} is not effective on {$date->toDateString()}.");
            }

            return $rate;
        }

        /** @var TaxRate|null $rate */
        $rate = TaxRate::query()
            ->where('is_active', true)
            ->where('is_default', true)
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_from')
                    ->orWhere('effective_from', '<=', $date->toDateString());
            })
            ->where(function (Builder $query) use ($date): void {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>=', $date->toDateString());
            })
            ->orderByDesc('id')
            ->first();

        return $rate;
    }

    /**
     * Compute a line's net amount, tax and gross total. An inclusive rate is
     * already embedded in the unit price, so the tax is extracted from it
     * instead of added on top of it.
     *
     * @return array{net: string, tax: string, total: string, tax_percent: string, tax_code: string|null, tax_rate_id: int|null, is_inclusive: bool}
     */
    public function computeLine(
        float|int|string $quantity,
        float|int|string $unitPrice,
        float|int|string $discountAmount = 0,
        ?TaxRate $taxRate = null,
    ): array {
        $quantity = (float) $quantity;
        $unitPrice = (float) $unitPrice;
        $percent = $taxRate === null ? 0.0 : (float) $taxRate->rate_percent;
        $isInclusive = $taxRate?->is_inclusive === true;

        if ($quantity <= 0 || $unitPrice < 0) {
            throw new ValidationFailedException('Line quantity must be positive and unit price non-negative.');
        }

        $gross = round($quantity * $unitPrice, 4);
        $discount = min(max(0.0, (float) $discountAmount), $gross);
        $taxable = $gross - $discount;
        $net = $isInclusive ? round($taxable / (1 + $percent / 100), 4) : round($taxable, 4);
        $tax = $isInclusive ? round($taxable - $net, 4) : round($net * $percent / 100, 4);

        return [
            'net' => $this->money->round($net),
            'tax' => $this->money->round($tax),
            'total' => $this->money->round($net + $tax),
            'tax_percent' => $this->money->round($percent, 6),
            'tax_code' => $taxRate?->code,
            'tax_rate_id' => $taxRate?->id,
            'is_inclusive' => $isInclusive,
        ];
    }

    /**
     * Verify that the stored invoice totals still agree with the tax snapshots
     * stored on its lines.
     */
    public function assertTotal(CustomerInvoice $invoice): void
    {
        $lines = $invoice->lines()->get(['line_type', 'quantity', 'unit_price', 'discount_amount', 'tax_amount', 'line_total']);

        $subtotal = 0.0;
        $discountTotal = 0.0;
        $taxTotal = 0.0;
        $total = 0.0;

        foreach ($lines as $line) {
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

        $expected = [
            'subtotal' => $this->money->round($subtotal),
            'discount_total' => $this->money->round($discountTotal),
            'tax_total' => $this->money->round($taxTotal),
            'total' => $this->money->round($total),
            'base_total' => $this->money->round($total * (float) $invoice->exchange_rate),
            'balance' => $this->money->round($total - (float) $invoice->paid_amount),
        ];

        foreach ($expected as $field => $value) {
            if ($this->money->toBase($value) !== $this->money->toBase($invoice->{$field})) {
                throw new ValidationFailedException("Invoice total mismatch for {$field}.");
            }
        }
    }

    private function isEffective(TaxRate $rate, CarbonImmutable $date): bool
    {
        $day = $date->toDateString();

        if ($rate->effective_from !== null && $rate->effective_from->toDateString() > $day) {
            return false;
        }

        return $rate->effective_until === null || $rate->effective_until->toDateString() >= $day;
    }
}
