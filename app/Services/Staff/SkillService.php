<?php

namespace App\Services\Staff;

use App\Enums\ProficiencyLevel;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\EmployeeSkill;
use App\Models\Skill;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use App\Support\Facades\Audit;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class SkillService
{
    /** @var array<string, int> */
    private const PROFICIENCY_RANK = [
        ProficiencyLevel::Beginner->value => 1,
        ProficiencyLevel::Intermediate->value => 2,
        ProficiencyLevel::Advanced->value => 3,
        ProficiencyLevel::Expert->value => 4,
    ];

    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    public function attach(
        Employee $employee,
        Skill $skill,
        ProficiencyLevel $proficiency,
        ?int $experienceMonths = null,
        ?CarbonImmutable $validUntil = null,
        ?Employee $verifiedBy = null,
    ): EmployeeSkill {
        $this->requireTenantId();
        $this->assertSameTenant($employee->tenant_id, $skill->tenant_id);

        return DB::transaction(function () use ($employee, $skill, $proficiency, $experienceMonths, $validUntil, $verifiedBy): EmployeeSkill {
            if (! $skill->is_active) {
                throw new ValidationFailedException('An inactive skill cannot be attached.');
            }

            if (EmployeeSkill::query()->where('employee_id', $employee->id)->where('skill_id', $skill->id)->exists()) {
                throw new DuplicateOperationException('This employee already has the skill.');
            }

            if ($skill->requires_certification && ! $this->hasValidCertification($employee)) {
                throw new ValidationFailedException('A verified, unexpired certification is required for this skill.');
            }

            $isVerified = $verifiedBy !== null;
            $verifiedAt = $isVerified ? $this->clock->now() : null;

            /** @var EmployeeSkill $employeeSkill */
            $employeeSkill = EmployeeSkill::query()->create([
                'employee_id' => $employee->id,
                'skill_id' => $skill->id,
                'proficiency_level' => $proficiency,
                'experience_months' => $experienceMonths,
                'is_verified' => $isVerified,
                'verified_by_employee_id' => $verifiedBy?->id,
                'verified_at' => $verifiedAt,
                'valid_until' => $validUntil?->toDateString(),
                'created_at' => $this->clock->now(),
            ]);

            Audit::record('skill.attached', $employeeSkill, [], [
                'employee_id' => $employee->id,
                'skill_id' => $skill->id,
                'proficiency_level' => $proficiency->value,
            ]);

            return $employeeSkill;
        });
    }

    public function verify(
        EmployeeSkill $employeeSkill,
        Employee $verifiedBy,
        ?CarbonImmutable $verifiedAt = null,
    ): EmployeeSkill {
        $this->requireTenantId();

        return DB::transaction(function () use ($employeeSkill, $verifiedBy, $verifiedAt): EmployeeSkill {
            $employeeSkill->is_verified = true;
            $employeeSkill->verified_by_employee_id = $verifiedBy->id;
            $employeeSkill->verified_at = $verifiedAt ?? $this->clock->now();
            $employeeSkill->save();

            Audit::record('skill.verified', $employeeSkill, [
                'is_verified' => false,
            ], [
                'is_verified' => true,
                'verified_by_employee_id' => $verifiedBy->id,
                'verified_at' => $employeeSkill->verified_at?->toIso8601String(),
            ]);

            return $employeeSkill;
        });
    }

    public function expire(EmployeeSkill $employeeSkill, ?CarbonImmutable $expiredOn = null): EmployeeSkill
    {
        $this->requireTenantId();

        return DB::transaction(function () use ($employeeSkill, $expiredOn): EmployeeSkill {
            $previous = $employeeSkill->valid_until?->toDateString();
            $employeeSkill->valid_until = ($expiredOn ?? $this->clock->today())->toDateString();
            $employeeSkill->save();

            Audit::record('skill.expired', $employeeSkill, [
                'valid_until' => $previous,
            ], ['valid_until' => $employeeSkill->valid_until?->toDateString()]);

            return $employeeSkill;
        });
    }

    public function mergeSkill(Skill $source, Skill $target): Skill
    {
        $tenantId = $this->requireTenantId();
        $this->assertSameTenant($source->tenant_id, $target->tenant_id);

        return DB::transaction(function () use ($source, $target, $tenantId): Skill {
            if ($source->is($target)) {
                throw new ValidationFailedException('A skill cannot be merged into itself.');
            }

            if (! $target->is_active) {
                throw new ValidationFailedException('The target skill must be active.');
            }

            EmployeeSkill::query()
                ->where('tenant_id', $tenantId)
                ->where('skill_id', $source->id)
                ->orderBy('id')
                ->each(function (EmployeeSkill $sourceSkill) use ($target): void {
                    /** @var EmployeeSkill|null $targetSkill */
                    $targetSkill = EmployeeSkill::query()
                        ->where('employee_id', $sourceSkill->employee_id)
                        ->where('skill_id', $target->id)
                        ->first();

                    $oldValues = ['skill_id' => $source->id];

                    if ($targetSkill === null) {
                        $sourceSkill->skill_id = $target->id;
                        $sourceSkill->save();
                        Audit::record('skill.merged', $sourceSkill, $oldValues, ['skill_id' => $target->id]);

                        return;
                    }

                    if ($this->isStronger($sourceSkill, $targetSkill)) {
                        $targetSkill->proficiency_level = $sourceSkill->proficiency_level;
                        $targetSkill->experience_months = $sourceSkill->experience_months;
                        $targetSkill->is_verified = $sourceSkill->is_verified;
                        $targetSkill->verified_by_employee_id = $sourceSkill->verified_by_employee_id;
                        $targetSkill->verified_at = $sourceSkill->verified_at;
                        $targetSkill->valid_until = $sourceSkill->valid_until;
                        $targetSkill->save();
                    }

                    $sourceSkill->delete();
                    Audit::record('skill.merge_discarded', $sourceSkill, $oldValues, ['skill_id' => $target->id]);
                });

            $source->delete();

            Audit::record('skill.merged_source', $source, [
                'skill_id' => $source->id,
            ], ['merged_into_skill_id' => $target->id]);

            return $target;
        });
    }

    private function hasValidCertification(Employee $employee): bool
    {
        return EmployeeCertification::query()
            ->where('employee_id', $employee->id)
            ->where('verification_status', 'VERIFIED')
            ->where(function ($query): void {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>=', $this->clock->today()->toDateString());
            })
            ->exists();
    }

    private function isStronger(EmployeeSkill $candidate, EmployeeSkill $current): bool
    {
        if ($candidate->is_verified !== $current->is_verified) {
            return $candidate->is_verified;
        }

        $candidateRank = self::PROFICIENCY_RANK[$candidate->proficiency_level->value] ?? 0;
        $currentRank = self::PROFICIENCY_RANK[$current->proficiency_level->value] ?? 0;

        if ($candidateRank !== $currentRank) {
            return $candidateRank > $currentRank;
        }

        return ($candidate->experience_months ?? 0) > ($current->experience_months ?? 0);
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for skill operations.');
    }

    private function assertSameTenant(?int $first, ?int $second): void
    {
        if ($first !== null && $second !== null && $first !== $second) {
            throw new TenantMismatchException('The related record belongs to another tenant.');
        }
    }
}
