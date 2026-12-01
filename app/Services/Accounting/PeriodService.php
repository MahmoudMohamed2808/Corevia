<?php

namespace App\Services\Accounting;

use App\Exceptions\Domain\PeriodClosedException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\AccountingPeriod;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class PeriodService
{
    private const OPEN = 'OPEN';

    private const CLOSED = 'CLOSED';

    public function __construct(protected ClockService $clock) {}

    /**
     * The accounting period covering the given date (today by default).
     */
    public function current(CarbonInterface|string|null $date = null): AccountingPeriod
    {
        $day = $this->toDate($date);
        $period = $this->findForDate($day);

        if ($period === null) {
            throw new ValidationFailedException("No accounting period covers {$day->toDateString()}.");
        }

        return $period;
    }

    public function close(AccountingPeriod $period): AccountingPeriod
    {
        if ($period->status !== self::OPEN) {
            throw new PeriodClosedException("Period {$period->period_number} is not open.");
        }

        return DB::transaction(function () use ($period): AccountingPeriod {
            $period->status = self::CLOSED;
            $period->closed_at = $this->clock->now();
            $period->save();

            $fiscalYear = $period->fiscalYear;

            if ($fiscalYear !== null && $fiscalYear->periods()->where('status', self::OPEN)->doesntExist()) {
                $fiscalYear->status = self::CLOSED;
                $fiscalYear->closed_at = $this->clock->now();
                $fiscalYear->save();
            }

            return $period->refresh();
        });
    }

    public function reopen(AccountingPeriod $period): AccountingPeriod
    {
        if ($period->status !== self::CLOSED) {
            throw new ValidationFailedException("Period {$period->period_number} is not closed.");
        }

        return DB::transaction(function () use ($period): AccountingPeriod {
            $period->status = self::OPEN;
            $period->closed_at = null;
            $period->save();

            $fiscalYear = $period->fiscalYear;

            if ($fiscalYear !== null && $fiscalYear->status === self::CLOSED) {
                $fiscalYear->status = self::OPEN;
                $fiscalYear->closed_at = null;
                $fiscalYear->save();
            }

            return $period->refresh();
        });
    }

    /**
     * Guard posting against a closed accounting period. Tenants that have not
     * configured periods yet can still post; an existing closed period always
     * blocks the operation.
     */
    public function assertOpen(CarbonInterface|string $date): void
    {
        $period = $this->findForDate($this->toDate($date));

        if ($period !== null && $period->status !== self::OPEN) {
            throw new PeriodClosedException("Accounting period {$period->period_number} is closed.");
        }
    }

    private function findForDate(CarbonImmutable $day): ?AccountingPeriod
    {
        /** @var AccountingPeriod|null $period */
        $period = AccountingPeriod::query()
            ->where('starts_on', '<=', $day->toDateString())
            ->where('ends_on', '>=', $day->toDateString())
            ->orderBy('period_number')
            ->first();

        return $period;
    }

    private function toDate(CarbonInterface|string|null $date): CarbonImmutable
    {
        if ($date === null) {
            return $this->clock->today();
        }

        return CarbonImmutable::parse($date)->startOfDay();
    }
}
