<?php

namespace App\Events;

use App\Models\Branch;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ScheduleGenerated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Employee $employee,
        public readonly CarbonImmutable $from,
        public readonly CarbonImmutable $to,
        public readonly int $shiftCount,
        public readonly ?Branch $branch = null,
    ) {}
}
