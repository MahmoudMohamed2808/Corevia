<?php

namespace App\Services\Staff;

use App\Enums\AvailabilityStatus;
use App\Enums\EmployeeStatus;
use App\Exceptions\Domain\InsufficientCapacityException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\TechnicianProfile;
use App\Models\WorkOrderAssignment;
use App\Services\Support\TenantManager;
use Illuminate\Support\Facades\DB;

class TechnicianService
{
    public function __construct(protected TenantManager $tenants) {}

    public function setAvailability(
        TechnicianProfile $profile,
        AvailabilityStatus $availability,
        bool $canReceiveAssignments = true,
    ): TechnicianProfile {
        $this->requireTenantId();

        return DB::transaction(function () use ($profile, $availability, $canReceiveAssignments): TechnicianProfile {
            $profile->availability_status = $availability;
            $profile->can_receive_assignments = $availability === AvailabilityStatus::Available
                ? $canReceiveAssignments
                : false;
            $profile->save();

            return $profile;
        });
    }

    public function canReceive(TechnicianProfile $profile): bool
    {
        $this->requireTenantId();

        $employee = $profile->employee;

        if ($employee === null || $employee->status !== EmployeeStatus::Active) {
            return false;
        }

        if ($profile->availability_status !== AvailabilityStatus::Available || ! $profile->can_receive_assignments) {
            return false;
        }

        return $this->openJobsCount($profile) < $profile->max_open_jobs;
    }

    public function openJobsCount(TechnicianProfile $profile): int
    {
        $this->requireTenantId();

        return WorkOrderAssignment::query()
            ->where('employee_id', $profile->employee_id)
            ->whereNull('ended_at')
            ->whereIn('status', ['ASSIGNED', 'ACCEPTED', 'IN_PROGRESS'])
            ->count();
    }

    public function assertCapacity(TechnicianProfile $profile): void
    {
        $this->requireTenantId();

        $employee = $profile->employee;

        if ($employee === null || $employee->status !== EmployeeStatus::Active) {
            throw new ValidationFailedException('The employee is not active.');
        }

        if ($profile->availability_status !== AvailabilityStatus::Available || ! $profile->can_receive_assignments) {
            throw new ValidationFailedException('The technician is not available for new assignments.');
        }

        if ($this->openJobsCount($profile) >= $profile->max_open_jobs) {
            throw new InsufficientCapacityException('The technician has reached the maximum number of open jobs.');
        }
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for technician operations.');
    }
}
