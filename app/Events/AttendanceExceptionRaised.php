<?php

namespace App\Events;

use App\Models\AttendanceException;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AttendanceExceptionRaised
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly AttendanceException $exception) {}
}
