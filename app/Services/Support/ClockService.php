<?php

namespace App\Services\Support;

use Carbon\CarbonImmutable;

/**
 * Single source of "now" for domain services. Tests freeze it instead of
 * relying on the real clock.
 */
class ClockService
{
    protected static ?CarbonImmutable $testNow = null;

    public function now(): CarbonImmutable
    {
        return static::$testNow ?? CarbonImmutable::now('UTC');
    }

    public function today(): CarbonImmutable
    {
        return $this->now()->startOfDay();
    }

    public function setTestNow(?CarbonImmutable $date): void
    {
        static::$testNow = $date;
    }

    public function clearTestNow(): void
    {
        static::$testNow = null;
    }
}
