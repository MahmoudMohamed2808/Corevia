<?php

namespace App\Services\System;

use App\Exceptions\Domain\TenantMismatchException;
use App\Models\TenantUsageMetric;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class UsageMeterService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
    ) {}

    /**
     * Add usage to the current billing period for a metric code.
     */
    public function increment(string $metricCode, float $amount = 1, ?CarbonImmutable $on = null): TenantUsageMetric
    {
        $this->requireTenantId();
        [$start, $end] = $this->period($on ?? $this->clock->now());

        return DB::transaction(function () use ($metricCode, $amount, $start, $end): TenantUsageMetric {
            /** @var TenantUsageMetric $metric */
            $metric = TenantUsageMetric::query()->firstOrCreate(
                [
                    'metric_code' => $metricCode,
                    'period_start' => $start->toDateString(),
                ],
                [
                    'period_end' => $end->toDateString(),
                    'value' => 0,
                    'created_at' => $this->clock->now(),
                ],
            );

            $metric->increment('value', $amount);

            return $metric->refresh();
        });
    }

    /**
     * All metric values for the period containing the given date.
     *
     * @return array<string, float>
     */
    public function snapshot(?CarbonImmutable $on = null): array
    {
        $this->requireTenantId();
        [$start] = $this->period($on ?? $this->clock->now());

        return TenantUsageMetric::query()
            ->where('period_start', $start->toDateString())
            ->get()
            ->mapWithKeys(static fn (TenantUsageMetric $metric): array => [
                $metric->metric_code => (float) $metric->value,
            ])
            ->all();
    }

    /**
     * Value of one metric for the period containing the given date.
     */
    public function periodValue(string $metricCode, ?CarbonImmutable $on = null): float
    {
        $this->requireTenantId();
        [$start] = $this->period($on ?? $this->clock->now());

        return (float) (TenantUsageMetric::query()
            ->where('metric_code', $metricCode)
            ->where('period_start', $start->toDateString())
            ->value('value') ?? 0);
    }

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    private function period(CarbonImmutable $date): array
    {
        return [$date->startOfMonth(), $date->endOfMonth()];
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenants->tenantId();

        if ($tenantId === null) {
            throw new TenantMismatchException('An active company is required to record usage.');
        }

        return $tenantId;
    }
}
