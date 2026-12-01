<?php

namespace App\Services\Staff;

use App\Events\CertificationVerified;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Employee;
use App\Models\EmployeeCertification;
use App\Models\TenantMembership;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CertificationService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    /**
     * @param  array{certification_name: string, issuing_authority?: string|null, certificate_number?: string|null, issued_at?: CarbonImmutable|null, expires_at?: CarbonImmutable|null, notes?: string|null}  $data
     */
    public function add(Employee $employee, array $data, ?TenantMembership $createdBy = null): EmployeeCertification
    {
        $this->requireTenantId();

        $issuedAt = $data['issued_at'] ?? null;
        $expiresAt = $data['expires_at'] ?? null;

        if ($issuedAt !== null && $expiresAt !== null && $expiresAt->lessThan($issuedAt)) {
            throw new ValidationFailedException('The expiry date cannot precede the issue date.');
        }

        return DB::transaction(function () use ($employee, $data, $createdBy, $issuedAt, $expiresAt): EmployeeCertification {
            /** @var EmployeeCertification $certification */
            $certification = EmployeeCertification::query()->create([
                'employee_id' => $employee->id,
                'certification_name' => $data['certification_name'],
                'issuing_authority' => $data['issuing_authority'] ?? null,
                'certificate_number' => $data['certificate_number'] ?? null,
                'issued_at' => $issuedAt?->toDateString(),
                'expires_at' => $expiresAt?->toDateString(),
                'verification_status' => 'PENDING',
                'notes' => $data['notes'] ?? null,
                'created_by_membership_id' => $createdBy?->id,
                'created_at' => $this->clock->now(),
            ]);

            return $certification;
        });
    }

    public function verify(EmployeeCertification $certification): EmployeeCertification
    {
        $this->requireTenantId();

        return DB::transaction(function () use ($certification): EmployeeCertification {
            if ($certification->verification_status === 'VERIFIED') {
                throw new ValidationFailedException('The certification is already verified.');
            }

            $certification->verification_status = 'VERIFIED';
            $certification->save();

            DB::afterCommit(fn (): mixed => event(new CertificationVerified($certification)));

            return $certification;
        });
    }

    public function reject(EmployeeCertification $certification, string $reason): EmployeeCertification
    {
        $this->requireTenantId();

        if (trim($reason) === '') {
            throw new ValidationFailedException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($certification, $reason): EmployeeCertification {
            $certification->verification_status = 'REJECTED';
            $certification->notes = trim(($certification->notes ?? '')."\n".'Rejected: '.$reason);
            $certification->save();

            return $certification;
        });
    }

    public function expireDue(?CarbonImmutable $asOf = null): int
    {
        $this->requireTenantId();

        $today = ($asOf ?? $this->clock->today())->toDateString();

        return DB::transaction(function () use ($today): int {
            $due = EmployeeCertification::query()
                ->whereIn('verification_status', ['PENDING', 'VERIFIED'])
                ->whereNotNull('expires_at')
                ->where('expires_at', '<', $today)
                ->get();

            foreach ($due as $certification) {
                $certification->verification_status = 'EXPIRED';
                $certification->save();
            }

            return $due->count();
        });
    }

    private function requireTenantId(): int
    {
        return $this->tenants->tenantId()
            ?? throw new ValidationFailedException('No active tenant context for certification operations.');
    }
}
