<?php

namespace App\Support\Facades;

use App\Services\Support\FeatureLimitService;
use Illuminate\Support\Facades\Facade;

/**
 * @method static bool allows(string $featureCode)
 * @method static float|null remaining(string $featureCode)
 * @method static void consume(string $featureCode, float $amount = 1)
 * @method static void assert(string $featureCode)
 *
 * @see FeatureLimitService
 */
class Entitlements extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return FeatureLimitService::class;
    }
}
