<?php

namespace App\Services\Support;

use App\Models\DocumentSequence;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Allocates document numbers with SELECT ... FOR UPDATE inside the caller's
 * transaction. Never opens its own transaction: that would create gaps.
 */
class SequenceService
{
    public function next(
        string $documentType,
        ?int $fiscalYear = null,
        ?int $branchId = null,
    ): string {
        $tenantId = app(TenantManager::class)->tenantId();

        if ($tenantId === null) {
            throw new DomainException('A company context is required to allocate a document number.');
        }

        $fiscalYear ??= (int) app(ClockService::class)->now()->year;

        /** @var DocumentSequence $sequence */
        $sequence = DocumentSequence::query()
            ->where('tenant_id', $tenantId)
            ->where('document_type', $documentType)
            ->where('fiscal_year', $fiscalYear)
            ->where('branch_scope_id', $branchId ?? 0)
            ->lockForUpdate()
            ->firstOrFail();

        $number = $sequence->next_number;
        $sequence->increment('next_number');

        return $sequence->prefix.str_pad((string) $number, $sequence->padding, '0', STR_PAD_LEFT);
    }

    public function peek(
        string $documentType,
        ?int $fiscalYear = null,
        ?int $branchId = null,
    ): string {
        $tenantId = app(TenantManager::class)->tenantId();
        $fiscalYear ??= (int) app(ClockService::class)->now()->year;

        $sequence = DocumentSequence::query()
            ->where('tenant_id', $tenantId)
            ->where('document_type', $documentType)
            ->where('fiscal_year', $fiscalYear)
            ->where('branch_scope_id', $branchId ?? 0)
            ->firstOrFail();

        return $sequence->prefix.str_pad((string) $sequence->next_number, $sequence->padding, '0', STR_PAD_LEFT);
    }

    public function createSequence(
        string $documentType,
        int $fiscalYear,
        ?int $branchId,
        string $prefix = '',
        int $padding = 6,
    ): DocumentSequence {
        return DB::transaction(fn (): DocumentSequence => DocumentSequence::query()->create([
            'tenant_id' => app(TenantManager::class)->tenantId(),
            'document_type' => $documentType,
            'fiscal_year' => $fiscalYear,
            'branch_id' => $branchId,
            'prefix' => $prefix,
            'padding' => $padding,
            'next_number' => 1,
        ]));
    }
}
