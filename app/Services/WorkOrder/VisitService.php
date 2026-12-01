<?php

namespace App\Services\WorkOrder;

use App\Enums\VisitStatus;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Employee;
use App\Models\Visit;
use App\Models\WorkOrder;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Schedules visits and records check-in/check-out location, accuracy and the
 * source (ONLINE/OFFLINE) of each captured position.
 */
class VisitService
{
    public function __construct(protected ClockService $clock) {}

    public function schedule(
        WorkOrder $workOrder,
        Employee $employee,
        CarbonImmutable $start,
        ?CarbonImmutable $end = null,
        string $source = 'ONLINE',
    ): Visit {
        if ($end !== null && $end->lessThanOrEqualTo($start)) {
            throw new ValidationFailedException('The visit end must be after its start.');
        }

        return DB::transaction(function () use ($workOrder, $employee, $start, $end, $source): Visit {
            $visitNumber = (int) $workOrder->visits()->max('visit_number') + 1;

            return Visit::query()->create([
                'work_order_id' => $workOrder->id,
                'employee_id' => $employee->id,
                'branch_id' => $workOrder->branch_id,
                'visit_number' => $visitNumber,
                'status' => VisitStatus::Scheduled,
                'scheduled_start_at' => $start,
                'scheduled_end_at' => $end,
                'source' => $source,
            ]);
        });
    }

    public function checkIn(
        Visit $visit,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters = null,
        string $source = 'ONLINE',
    ): Visit {
        if ($visit->checked_in_at !== null) {
            throw new DuplicateOperationException('This visit has already been checked in.');
        }

        if (! in_array($visit->status, [VisitStatus::Scheduled, VisitStatus::EnRoute], true)) {
            throw new ValidationFailedException('Only a scheduled or en-route visit can be checked in.');
        }

        return DB::transaction(function () use ($visit, $latitude, $longitude, $accuracyMeters, $source): Visit {
            $visit->check_in_latitude = $latitude;
            $visit->check_in_longitude = $longitude;
            $visit->check_in_accuracy_meters = $accuracyMeters;
            $visit->checked_in_at = $this->clock->now();
            $visit->source = $source;

            return $visit->transitionTo(VisitStatus::OnSite);
        });
    }

    public function checkOut(
        Visit $visit,
        float $latitude,
        float $longitude,
        ?float $accuracyMeters = null,
        string $source = 'ONLINE',
    ): Visit {
        if ($visit->status !== VisitStatus::OnSite || $visit->checked_in_at === null) {
            throw new ValidationFailedException('The visit must be checked in before checking out.');
        }

        if ($visit->checked_out_at !== null) {
            throw new DuplicateOperationException('This visit has already been checked out.');
        }

        return DB::transaction(function () use ($visit, $latitude, $longitude, $accuracyMeters, $source): Visit {
            $visit->check_out_latitude = $latitude;
            $visit->check_out_longitude = $longitude;
            $visit->check_out_accuracy_meters = $accuracyMeters;
            $visit->checked_out_at = $this->clock->now();
            $visit->source = $source;
            $visit->save();

            return $visit;
        });
    }

    public function complete(Visit $visit, ?string $notes = null): Visit
    {
        if ($visit->status !== VisitStatus::OnSite || $visit->checked_out_at === null) {
            throw new ValidationFailedException('The visit must be checked out before it can be completed.');
        }

        return DB::transaction(function () use ($visit, $notes): Visit {
            $visit->notes = $notes;

            return $visit->transitionTo(VisitStatus::Completed);
        });
    }
}
