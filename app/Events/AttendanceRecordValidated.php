<?php

namespace App\Events;

use App\Models\AttendanceRecord;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class AttendanceRecordValidated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly AttendanceRecord $record) {}
}
