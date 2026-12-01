<?php

namespace App\Services\WorkOrder;

use App\Enums\AvailabilityStatus;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Employee;
use App\Models\EmployeeSkill;
use App\Models\TechnicianProfile;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Ranks technicians for a work order using required skills, current load and
 * distance from the assigned branch to the customer site.
 */
class DispatchService
{
    public function __construct(protected AssignmentService $assignments) {}

    public function score(Employee $employee, WorkOrder $workOrder): float
    {
        $profile = $employee->technicianProfile()->first();

        if ($profile === null) {
            return 0.0;
        }

        $requiredSkillId = $workOrder->service()->first()?->required_skill_id;
        $skillMatch = $requiredSkillId !== null && $this->hasSkill($employee, (int) $requiredSkillId);

        $maxJobs = max(1, (int) $profile->max_open_jobs);
        $openJobs = $this->openJobsCount($employee);
        $loadScore = max(0.0, 1.0 - $openJobs / $maxJobs);

        $radiusKm = max(1.0, (float) $profile->service_radius_km);
        $distanceKm = $this->distanceKm($workOrder);
        $distanceScore = max(0.0, 1.0 - $distanceKm / $radiusKm);

        return round(50.0 * ($skillMatch ? 1.0 : 0.0) + 25.0 * $loadScore + 25.0 * $distanceScore, 2);
    }

    /**
     * @return Collection<int, array{employee_id: int, score: float, skill_match: bool, open_jobs: int, distance_km: float}>
     */
    public function suggest(WorkOrder $workOrder, int $limit = 5): Collection
    {
        if ($workOrder->status->isFinal()) {
            throw new ValidationFailedException('A closed work order cannot be dispatched.');
        }

        $requiredSkillId = $workOrder->service()->first()?->required_skill_id;
        $distanceKm = $this->distanceKm($workOrder);

        $candidates = TechnicianProfile::query()
            ->where('can_receive_assignments', true)
            ->where('availability_status', AvailabilityStatus::Available->value)
            ->get()
            ->map(function (TechnicianProfile $profile) use ($requiredSkillId, $distanceKm): ?array {
                $employee = $profile->employee()->first();

                if ($employee === null) {
                    return null;
                }

                $openJobs = $this->openJobsCount($employee);

                if ($openJobs >= (int) $profile->max_open_jobs) {
                    return null;
                }

                $skillMatch = $requiredSkillId !== null && $this->hasSkill($employee, (int) $requiredSkillId);

                return [
                    'employee_id' => $employee->id,
                    'score' => round(
                        50.0 * ($skillMatch ? 1.0 : 0.0)
                        + 25.0 * max(0.0, 1.0 - $openJobs / max(1, (int) $profile->max_open_jobs))
                        + 25.0 * max(0.0, 1.0 - $distanceKm / max(1.0, (float) $profile->service_radius_km)),
                        2,
                    ),
                    'skill_match' => $skillMatch,
                    'open_jobs' => $openJobs,
                    'distance_km' => round($distanceKm, 2),
                ];
            })
            ->filter()
            ->values();

        /** @var Collection<int, array{employee_id: int, score: float, skill_match: bool, open_jobs: int, distance_km: float}> $candidates */
        $candidates = $candidates->sortByDesc('score')->values()->take(max(0, $limit));

        return $candidates;
    }

    /**
     * @param  array<int, array{work_order_id: int, employee_id: int, role?: string}>  $workOrders
     * @return Collection<int, WorkOrderAssignment>
     */
    public function bulkAssign(array $workOrders): Collection
    {
        return DB::transaction(function () use ($workOrders): Collection {
            /** @var Collection<int, WorkOrderAssignment> $assignments */
            $assignments = collect();

            foreach ($workOrders as $entry) {
                $workOrder = WorkOrder::query()->findOrFail($entry['work_order_id']);
                $employee = Employee::query()->findOrFail($entry['employee_id']);

                $assignments->push($this->assignments->assign($workOrder, $employee, $entry['role'] ?? 'LEAD'));
            }

            return $assignments;
        });
    }

    private function openJobsCount(Employee $employee): int
    {
        return WorkOrderAssignment::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['ASSIGNED', 'ACCEPTED'])
            ->count();
    }

    private function hasSkill(Employee $employee, int $skillId): bool
    {
        return EmployeeSkill::query()
            ->where('employee_id', $employee->id)
            ->where('skill_id', $skillId)
            ->where('is_verified', true)
            ->exists();
    }

    private function distanceKm(WorkOrder $workOrder): float
    {
        $branch = $workOrder->branch()->first();
        $site = $workOrder->site()->first();

        if ($branch === null || $site === null || $site->latitude === null || $site->longitude === null) {
            return 0.0;
        }

        return $this->haversine(
            (float) $branch->latitude,
            (float) $branch->longitude,
            (float) $site->latitude,
            (float) $site->longitude,
        );
    }

    private function haversine(float $fromLat, float $fromLon, float $toLat, float $toLon): float
    {
        $deltaLat = deg2rad($toLat - $fromLat);
        $deltaLon = deg2rad($toLon - $fromLon);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($fromLat)) * cos(deg2rad($toLat)) * sin($deltaLon / 2) ** 2;
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return 6371.0 * $c;
    }
}
