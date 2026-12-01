<?php

namespace App\Events;

use App\Models\Service;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ServiceDuplicated
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly Service $source,
        public readonly Service $duplicate,
    ) {}
}
