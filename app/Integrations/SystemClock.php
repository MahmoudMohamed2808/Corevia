<?php

namespace App\Integrations;

use App\Contracts\Clock;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;

class SystemClock implements Clock
{
    public function __construct(private readonly ClockService $clock) {}

    public function now(): CarbonImmutable
    {
        return $this->clock->now();
    }

    public function today(): CarbonImmutable
    {
        return $this->clock->today();
    }
}
