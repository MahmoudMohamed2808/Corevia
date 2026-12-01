<?php

namespace App\Services\Catalog;

use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\Service;
use App\Models\ServiceAvailabilityRule;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class AvailabilityService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * Active rules for the branch, service-specific rules first, then generic
     * branch-wide rules as a fallback.
     *
     * @return Collection<int, ServiceAvailabilityRule>
     */
    public function rulesFor(Branch $branch, ?Service $service = null): Collection
    {
        return ServiceAvailabilityRule::query()
            ->where('branch_id', $branch->id)
            ->where('is_active', true)
            ->when($service !== null, function (Builder $query) use ($service): void {
                $query->where(function (Builder $query) use ($service): void {
                    $query->where('service_id', $service->id)->orWhereNull('service_id');
                });
            })
            ->orderByRaw('service_id is null')
            ->orderBy('id')
            ->get();
    }

    /**
     * Checks service state, opening hours, lead time and remaining slot
     * capacity. No reservation is made here; SlotService owns that.
     */
    public function isSlotAvailable(
        Branch $branch,
        Service $service,
        CarbonImmutable|string $startAt,
        int $requiredCapacity = 1,
    ): bool {
        if (! $service->is_active || ! $service->is_bookable) {
            return false;
        }

        $start = $startAt instanceof CarbonImmutable ? $startAt : CarbonImmutable::parse($startAt);
        $rules = $this->rulesFor($branch, $service);

        if ($rules->isEmpty() || $requiredCapacity < 1) {
            return false;
        }

        foreach ($rules as $rule) {
            if ((int) $rule->day_of_week !== $start->dayOfWeek || ! $this->leadTimeOk($rule, $start)) {
                continue;
            }

            $duration = max(1, (int) $rule->slot_duration_minutes);
            $open = CarbonImmutable::parse($start->toDateString().' '.$rule->open_time);
            $close = CarbonImmutable::parse($start->toDateString().' '.$rule->close_time);
            $end = $start->addMinutes($duration);

            if ($start->lessThan($open) || $end->greaterThan($close)) {
                continue;
            }

            if ($start->diffInMinutes($open) % $duration !== 0) {
                continue;
            }

            /** @var BookingSlot|null $slot */
            $slot = BookingSlot::query()
                ->where('branch_id', $branch->id)
                ->where('service_id', $service->id)
                ->where('slot_start_at', $start)
                ->where('is_active', true)
                ->first();

            if ($slot !== null && $slot->booked_count + $requiredCapacity > $slot->capacity) {
                continue;
            }

            return true;
        }

        return false;
    }

    public function leadTimeOk(ServiceAvailabilityRule $rule, CarbonImmutable|string $startAt): bool
    {
        $start = $startAt instanceof CarbonImmutable ? $startAt : CarbonImmutable::parse($startAt);
        $now = $this->clock->now();

        return $start->greaterThanOrEqualTo($now->addHours((int) $rule->lead_time_hours))
            && $start->lessThanOrEqualTo($now->addDays((int) $rule->max_advance_days));
    }
}
