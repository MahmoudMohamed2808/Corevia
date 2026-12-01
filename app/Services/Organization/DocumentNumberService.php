<?php

namespace App\Services\Organization;

use App\Models\DocumentSequence;
use App\Services\Support\ClockService;
use App\Services\Support\SequenceService;
use App\Services\Support\TenantManager;

/**
 * Maps document classes to their sequence key and exposes numbering to
 * models and services.
 */
class DocumentNumberService
{
    public function __construct(
        protected SequenceService $sequences,
        protected ClockService $clock,
    ) {}

    public function next(string $documentType, ?int $branchId = null): string
    {
        return $this->sequences->next(
            $documentType,
            (int) $this->clock->now()->year,
            $branchId,
        );
    }

    public function peek(string $documentType, ?int $branchId = null): string
    {
        return $this->sequences->peek(
            $documentType,
            (int) $this->clock->now()->year,
            $branchId,
        );
    }

    public function reset(string $documentType, int $fiscalYear, ?int $branchId = null): string
    {
        $tenantId = app(TenantManager::class)->tenantId();

        $sequence = DocumentSequence::query()
            ->where('tenant_id', $tenantId)
            ->where('document_type', $documentType)
            ->where('fiscal_year', $fiscalYear)
            ->where('branch_scope_id', $branchId ?? 0)
            ->firstOrFail();

        $sequence->update(['next_number' => 1]);

        return $this->sequences->peek($documentType, $fiscalYear, $branchId);
    }
}
