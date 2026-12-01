<?php

namespace App\Events;

use App\Models\Service;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ServiceBookabilityChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Service $service,
        public readonly bool $isBookable,
    ) {}
}
