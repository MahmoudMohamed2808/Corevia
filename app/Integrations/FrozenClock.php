<?php

namespace App\Integrations;

use App\Contracts\Clock;
use Carbon\CarbonImmutable;

class FrozenClock implements Clock
{
    public function __construct(private readonly CarbonImmutable $frozen) {}

    public function now(): CarbonImmutable
    {
        return $this->frozen;
    }

    public function today(): CarbonImmutable
    {
        return $this->frozen->startOfDay();
    }
}
