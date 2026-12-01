<?php

namespace App\Services\Booking;

use App\Exceptions\Domain\InsufficientCapacityException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\BookingSlot;
use App\Models\Branch;
use App\Models\ServiceAvailabilityRule;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class SlotService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * Materialises slots from the branch's active availability rules. Existing
     * slots are left untouched, so calling this twice is idempotent.
     *
     * @return Collection<int, BookingSlot>
     */
    public function generate(Branch $branch, int $days): Collection
    {
        if ($days < 1 || $days > 366) {
            throw new ValidationFailedException('Slot generation must cover between 1 and 366 days.');
        }

        /** @var Collection<int, ServiceAvailabilityRule> $rules */
        $rules = ServiceAvailabilityRule::query()
            ->where('branch_id', $branch->id)
            ->where('is_active', true)
            ->get();

        /** @var Collection<int, BookingSlot> $slots */
        $slots = new Collection;

        if ($rules->isEmpty()) {
            return $slots;
        }

        return DB::transaction(function () use ($branch, $days, $rules, $slots): Collection {
            $today = $this->clock->today();

            for ($offset = 0; $offset < $days; $offset++) {
                $date = $today->addDays($offset);

                foreach ($rules as $rule) {
                    if ((int) $rule->day_of_week !== $date->dayOfWeek) {
                        continue;
                    }

                    $duration = max(1, (int) $rule->slot_duration_minutes);
                    $open = CarbonImmutable::parse($date->toDateString().' '.$rule->open_time);
                    $close = CarbonImmutable::parse($date->toDateString().' '.$rule->close_time);

                    for ($cursor = $open; $cursor->lessThan($close); $cursor = $cursor->addMinutes($duration)) {
                        $end = $cursor->addMinutes($duration);

                        if ($end->greaterThan($close)) {
                            break;
                        }

                        /** @var BookingSlot $slot */
                        $slot = BookingSlot::query()->firstOrCreate(
                            [
                                'branch_id' => $branch->id,
                                'service_id' => $rule->service_id,
                                'slot_start_at' => $cursor,
                            ],
                            [
                                'slot_end_at' => $end,
                                'capacity' => (int) $rule->capacity_per_slot,
                                'booked_count' => 0,
                                'is_active' => true,
                                'created_at' => $this->clock->now(),
                            ],
                        );

                        $slots->put($slot->id, $slot);
                    }
                }
            }

            return $slots;
        });
    }

    /**
     * Atomic reservation: the counter only moves while the slot still has
     * room, so concurrent callers cannot overbook it.
     */
    public function reserve(BookingSlot $slot): BookingSlot
    {
        $updated = DB::table('booking_slots')
            ->where('tenant_id', $slot->tenant_id)
            ->where('id', $slot->id)
            ->where('is_active', true)
            ->whereColumn('booked_count', '<', 'capacity')
            ->increment('booked_count');

        if ($updated === 0) {
            throw new InsufficientCapacityException("Slot {$slot->id} has no capacity left.");
        }

        return $slot->refresh();
    }

    public function release(BookingSlot $slot): BookingSlot
    {
        DB::table('booking_slots')
            ->where('tenant_id', $slot->tenant_id)
            ->where('id', $slot->id)
            ->where('booked_count', '>', 0)
            ->decrement('booked_count');

        return $slot->refresh();
    }
}
