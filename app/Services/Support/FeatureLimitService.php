<?php

namespace App\Services\Support;

use App\Exceptions\Domain\LimitExceededException;

/**
 * Resolves effective plan limits for the current company. Feature values are
 * seeded from plans/plan_features and cached per request.
 */
class FeatureLimitService
{
    /** @var array<string, mixed> */
    private array $resolved = [];

    public function allows(string $featureCode): bool
    {
        $limit = $this->resolve($featureCode);

        if (is_bool($limit)) {
            return $limit;
        }

        return $limit === null || $this->remaining($featureCode) > 0;
    }

    public function remaining(string $featureCode): ?float
    {
        $limit = $this->resolve($featureCode);

        return is_numeric($limit) ? max(0, (float) $limit - $this->usage($featureCode)) : null;
    }

    public function consume(string $featureCode, float $amount = 1): void
    {
        if (! $this->allows($featureCode) || ($limit = $this->remaining($featureCode)) !== null && $limit < $amount) {
            throw new LimitExceededException("Feature limit exceeded: {$featureCode}");
        }
    }

    public function assert(string $featureCode): void
    {
        if (! $this->allows($featureCode)) {
            throw new LimitExceededException("Feature is not available: {$featureCode}");
        }
    }

    public function refreshCache(): static
    {
        $this->resolved = [];

        return $this;
    }

    protected function resolve(string $featureCode): mixed
    {
        if (array_key_exists($featureCode, $this->resolved)) {
            return $this->resolved[$featureCode];
        }

        $tenant = app(TenantManager::class)->tenant();

        if ($tenant === null) {
            return $this->resolved[$featureCode] = false;
        }

        $feature = $tenant->activeSubscription()
            ?->plan()
            ->features()
            ->where('code', $featureCode)
            ->first();

        return $this->resolved[$featureCode] = $feature?->pivot?->is_enabled
            ? ($feature->pivot->limit_value === null ? true : (float) $feature->pivot->limit_value)
            : false;
    }

    protected function usage(string $featureCode): float
    {
        return (float) (app(TenantManager::class)->tenant()
            ?->usageMetrics()
            ->where('metric_code', $featureCode)
            ->value('value') ?? 0);
    }
}
