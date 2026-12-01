<?php

namespace App\Services\Attendance;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionStatus;
use App\Events\AttendanceExceptionRaised;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\AttendanceEvent;
use App\Models\AttendanceException;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\ShiftAssignment;
use App\Models\TenantMembership;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class AttendanceExceptionService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    /**
     * @param  array<string, mixed>  $evidence
     */
    public function raise(
        Employee $employee,
        string $exceptionCode,
        ExceptionSeverity $severity,
        ?AttendanceRecord $record = null,
        ?AttendanceEvent $event = null,
        ?ShiftAssignment $shift = null,
        ?string $description = null,
        array $evidence = [],
    ): AttendanceException {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $tenantId);

        foreach ([$record, $event, $shift] as $related) {
            if ($related !== null) {
                $this->assertSameTenant($related->tenant_id, $tenantId);
            }
        }

        if (trim($exceptionCode) === '') {
            throw new ValidationFailedException('An exception code is required.');
        }

        return DB::transaction(function () use ($employee, $exceptionCode, $severity, $record, $event, $shift, $description, $evidence): AttendanceException {
            /** @var AttendanceException $exception */
            $exception = AttendanceException::query()->create([
                'employee_id' => $employee->id,
                'attendance_record_id' => $record?->id,
                'attendance_event_id' => $event?->id,
                'shift_assignment_id' => $shift?->id,
                'exception_code' => $exceptionCode,
                'severity' => $severity,
                'description' => $description,
                'evidence' => $evidence === [] ? null : $evidence,
                'status' => ExceptionStatus::Open,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new AttendanceExceptionRaised($exception)));

            return $exception;
        });
    }

    public function resolve(
        AttendanceException $exception,
        TenantMembership $resolvedBy,
        ?string $note = null,
    ): AttendanceException {
        $this->requireTenantId();

        return DB::transaction(function () use ($exception, $resolvedBy, $note): AttendanceException {
            $exception->resolved_by_membership_id = $resolvedBy->id;
            $exception->resolution_note = $note;
            $exception->resolved_at = $this->clock->now();
            $exception->transitionTo(ExceptionStatus::Resolved);

            return $exception;
        });
    }

    public function waive(
        AttendanceException $exception,
        TenantMembership $resolvedBy,
        ?string $note = null,
    ): AttendanceException {
        $this->requireTenantId();

        return DB::transaction(function () use ($exception, $resolvedBy, $note): AttendanceException {
            $exception->resolved_by_membership_id = $resolvedBy->id;
            $exception->resolution_note = $note;
            $exception->resolved_at = $this->clock->now();
            $exception->transitionTo(ExceptionStatus::Waived);

            return $exception;
        });
    }

    /**
     * @param  Collection<int, AttendanceException>  $exceptions
     */
    public function bulkResolve(
        Collection $exceptions,
        TenantMembership $resolvedBy,
        ?string $note = null,
    ): int {
        $this->requireTenantId();

        return DB::transaction(function () use ($exceptions, $resolvedBy, $note): int {
            $count = 0;

            foreach ($exceptions as $exception) {
                $this->resolve($exception, $resolvedBy, $note);
                $count++;
            }

            return $count;
        });
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for attendance exceptions.');
    }

    private function assertSameTenant(?int $tenantId, int $expected): void
    {
        if ($tenantId !== null && $tenantId !== $expected) {
            throw new TenantMismatchException('The related record belongs to another tenant.');
        }
    }
}
