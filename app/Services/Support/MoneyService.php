<?php

namespace App\Services\Support;

use InvalidArgumentException;

/**
 * All monetary values are stored with four decimal places. Formatting and
 * parsing go through this service so every module uses the same rounding.
 */
class MoneyService
{
    private const SCALE = 10000;

    public function toBase(string|int|float $amount): int
    {
        return (int) round(((float) $amount) * self::SCALE);
    }

    public function fromBase(int $baseUnits): string
    {
        $sign = $baseUnits < 0 ? '-' : '';
        $absolute = abs($baseUnits);

        return sprintf(
            '%s%d.%04d',
            $sign,
            intdiv($absolute, self::SCALE),
            $absolute % self::SCALE,
        );
    }

    public function round(string|int|float $amount, int $decimals = 4): string
    {
        return number_format((float) $amount, $decimals, '.', '');
    }

    public function parse(string $amount): string
    {
        $normalized = str_replace(',', '', trim($amount));

        if (! is_numeric($normalized)) {
            throw new InvalidArgumentException("Invalid money value: {$amount}");
        }

        return $this->round($normalized);
    }

    public function format(string|int|float $amount, string $currency = 'EGP', string $locale = 'ar'): string
    {
        $formatted = number_format((float) $amount, 2, '.', ',');

        return $locale === 'ar' ? "{$formatted} {$currency}" : "{$currency} {$formatted}";
    }
}
