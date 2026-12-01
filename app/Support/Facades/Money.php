<?php

namespace App\Support\Facades;

use App\Services\Support\MoneyService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static int toBase(string|int|float $amount)
 * @method static string fromBase(int $baseUnits)
 * @method static string format(string|int|float $amount, string $currency = 'EGP', string $locale = 'ar')
 *
 * @see MoneyService
 */
class Money extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return MoneyService::class;
    }
}
