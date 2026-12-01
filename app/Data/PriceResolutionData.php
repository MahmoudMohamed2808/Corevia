<?php

namespace App\Data;

use Carbon\CarbonImmutable;

/**
 * The effective price for a service, together with the reason it won.
 *
 * @phpstan-type PriceCandidate array{id: int, scope: string, price: string, effective_from: string, effective_until: string|null}
 */
final readonly class PriceResolutionData
{
    /**
     * @param  array<int, PriceCandidate>  $candidates
     */
    public function __construct(
        public string $amount,
        public string $source,
        public ?int $servicePriceId,
        public bool $matched,
        public string $reason,
        public CarbonImmutable $date,
        public array $candidates = [],
    ) {}
}
