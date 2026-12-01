<?php

namespace App\Listeners;

use App\Events\AttendanceEventAccepted;
use App\Models\AttendanceRecord;
use App\Services\Attendance\AttendanceCalculationService;
use App\Services\Support\TenantManager;
use Illuminate\Contracts\Queue\ShouldQueue;

final class RecalculateAttendanceRecord implements ShouldQueue
{
    public function __construct(
        protected AttendanceCalculationService $calculations,
        protected TenantManager $tenants,
    ) {}

    public function handle(AttendanceEventAccepted $event): void
    {
        $attendanceEvent = $event->event;
        $tenant = $attendanceEvent->tenant;
        $occurredAt = $attendanceEvent->normalized_occurred_at ?? $attendanceEvent->server_received_at;

        if ($tenant === null || $occurredAt === null) {
            return;
        }

        $record = AttendanceRecord::query()
            ->where('employee_id', $attendanceEvent->employee_id)
            ->where('attendance_date', $occurredAt->toDateString())
            ->first();

        if ($record === null) {
            return;
        }

        $this->tenants->runFor($tenant, fn () => $this->calculations->recalculate($record));
    }
}
