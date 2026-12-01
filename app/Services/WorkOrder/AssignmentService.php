<?php

namespace App\Services\WorkOrder;

use App\Enums\AvailabilityStatus;
use App\Enums\WorkOrderStatus;
use App\Events\WorkOrderAssigned;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\InsufficientCapacityException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Employee;
use App\Models\EmployeeSkill;
use App\Models\TenantMembership;
use App\Models\WorkOrder;
use App\Models\WorkOrderAssignment;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

/**
 * Assigns technicians to work orders after checking availability, open-job
 * capacity and the skill required by the work order's service.
 */
class AssignmentService
{
    public function __construct(
        protected ClockService $clock,
        protected WorkOrderStateMachine $stateMachine,
    ) {}

    public function assign(
        WorkOrder $workOrder,
        Employee $employee,
        string $role = 'LEAD',
        ?TenantMembership $assignedBy = null,
        ?string $notes = null,
    ): WorkOrderAssignment {
        $this->assertAssignable($workOrder, $employee);

        return DB::transaction(function () use ($workOrder, $employee, $role, $assignedBy, $notes): WorkOrderAssignment {
            $assignment = $this->openAssignment($workOrder, $employee);

            if ($assignment === null) {
                $assignment = WorkOrderAssignment::query()->create([
                    'work_order_id' => $workOrder->id,
                    'employee_id' => $employee->id,
                    'assignment_role' => $role,
                    'status' => 'ASSIGNED',
                    'assigned_by_membership_id' => $assignedBy?->id,
                    'assigned_at' => $this->clock->now(),
                    'notes' => $notes,
                ]);
            }

            if ($workOrder->canTransitionTo(WorkOrderStatus::Assigned)) {
                $this->stateMachine->transition($workOrder, WorkOrderStatus::Assigned, 'Technician assigned', $assignedBy);
            }

            DB::afterCommit(function () use ($workOrder, $assignment): void {
                event(new WorkOrderAssigned($workOrder, $assignment));
            });

            return $assignment;
        });
    }

    public function reassign(
        WorkOrderAssignment $assignment,
        Employee $newEmployee,
        ?TenantMembership $assignedBy = null,
    ): WorkOrderAssignment {
        /** @var WorkOrder $workOrder */
        $workOrder = $assignment->workOrder()->firstOrFail();

        if ($assignment->employee_id === $newEmployee->id) {
            throw new DuplicateOperationException('The technician is already assigned to this work order.');
        }

        $this->assertAssignable($workOrder, $newEmployee);

        return DB::transaction(function () use ($assignment, $workOrder, $newEmployee, $assignedBy): WorkOrderAssignment {
            $assignment->status = 'RELEASED';
            $assignment->ended_at = $this->clock->now();
            $assignment->save();

            $replacement = WorkOrderAssignment::query()->create([
                'work_order_id' => $workOrder->id,
                'employee_id' => $newEmployee->id,
                'assignment_role' => $assignment->assignment_role,
                'status' => 'ASSIGNED',
                'assigned_by_membership_id' => $assignedBy?->id,
                'assigned_at' => $this->clock->now(),
                'notes' => $assignment->notes,
            ]);

            DB::afterCommit(function () use ($workOrder, $replacement): void {
                event(new WorkOrderAssigned($workOrder, $replacement));
            });

            return $replacement;
        });
    }

    public function accept(WorkOrderAssignment $assignment): WorkOrderAssignment
    {
        if ($assignment->status !== 'ASSIGNED') {
            throw new ValidationFailedException('Only a pending assignment can be accepted.');
        }

        return DB::transaction(function () use ($assignment): WorkOrderAssignment {
            $assignment->status = 'ACCEPTED';
            $assignment->responded_at = $this->clock->now();
            $assignment->save();

            return $assignment;
        });
    }

    public function decline(WorkOrderAssignment $assignment): WorkOrderAssignment
    {
        if ($assignment->status !== 'ASSIGNED') {
            throw new ValidationFailedException('Only a pending assignment can be declined.');
        }

        return DB::transaction(function () use ($assignment): WorkOrderAssignment {
            $assignment->status = 'DECLINED';
            $assignment->responded_at = $this->clock->now();
            $assignment->ended_at = $this->clock->now();
            $assignment->save();

            return $assignment;
        });
    }

    public function remove(WorkOrderAssignment $assignment): void
    {
        DB::transaction(function () use ($assignment): void {
            if (in_array($assignment->status, ['COMPLETED', 'REMOVED'], true)) {
                throw new ValidationFailedException('A finished assignment cannot be removed.');
            }

            $assignment->status = 'REMOVED';
            $assignment->ended_at = $this->clock->now();
            $assignment->save();
        });
    }

    private function assertAssignable(WorkOrder $workOrder, Employee $employee): void
    {
        if ($workOrder->status->isFinal()) {
            throw new ValidationFailedException('A closed work order cannot receive assignments.');
        }

        $profile = $employee->technicianProfile()->first();

        if ($profile === null) {
            throw new ValidationFailedException('The employee does not have a technician profile.');
        }

        if (! $profile->can_receive_assignments || $profile->availability_status !== AvailabilityStatus::Available) {
            throw new InsufficientCapacityException('The technician is not available for new assignments.');
        }

        $maxOpenJobs = (int) $profile->max_open_jobs;

        if ($this->openJobsCount($employee) >= $maxOpenJobs) {
            throw new InsufficientCapacityException('The technician has reached the maximum number of open jobs.');
        }

        $requiredSkillId = $workOrder->service()->first()?->required_skill_id;

        if ($requiredSkillId !== null && ! $this->hasSkill($employee, (int) $requiredSkillId)) {
            throw new ValidationFailedException('The technician does not hold the required verified skill.');
        }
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
            ->where(function ($query): void {
                $query->whereNull('valid_until')->orWhere('valid_until', '>=', $this->clock->today());
            })
            ->exists();
    }

    private function openAssignment(WorkOrder $workOrder, Employee $employee): ?WorkOrderAssignment
    {
        /** @var WorkOrderAssignment|null $assignment */
        $assignment = WorkOrderAssignment::query()
            ->where('work_order_id', $workOrder->id)
            ->where('employee_id', $employee->id)
            ->whereIn('status', ['ASSIGNED', 'ACCEPTED'])
            ->first();

        return $assignment;
    }
}
