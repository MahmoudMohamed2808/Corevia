<?php

namespace App\Events;

use App\Models\AttendanceEvent;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AttendanceEventAccepted
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly AttendanceEvent $event) {}
}
