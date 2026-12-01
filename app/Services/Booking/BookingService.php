<?php

namespace App\Services\Booking;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Events\BookingCancelled;
use App\Events\BookingConfirmed;
use App\Events\BookingNoShow;
use App\Events\BookingRequested;
use App\Events\BookingRescheduled;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\BookingStatusHistory;
use App\Models\Service;
use App\Services\Organization\SettingsService;
use App\Services\Support\ClockService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class BookingService
{
    public function __construct(
        protected ClockService $clock,
        protected SlotService $slots,
        protected SettingsService $settings,
    ) {}

    /**
     * @param  array{customer_id: int, branch_id: int, service_id: int, requested_start_at: CarbonImmutable|string, customer_site_id?: int|null, customer_contact_id?: int|null, asset_id?: int|null, service_package_id?: int|null, booking_slot_id?: int|null, booking_mode?: BookingMode|string, priority?: string, source?: string, customer_note?: string|null, internal_note?: string|null, created_by_membership_id?: int|null, customer_user_id?: int|null}  $attributes
     */
    public function create(array $attributes): Booking
    {
        /** @var Service $service */
        $service = Service::query()->findOrFail($attributes['service_id']);

        if (! $service->is_active) {
            throw new ValidationFailedException('Bookings cannot be requested for an inactive service.');
        }

        $start = $attributes['requested_start_at'] instanceof CarbonImmutable
            ? $attributes['requested_start_at']
            : CarbonImmutable::parse($attributes['requested_start_at']);

        return DB::transaction(function () use ($attributes, $service, $start): Booking {
            $slot = null;

            if (isset($attributes['booking_slot_id'])) {
                /** @var BookingSlot $slot */
                $slot = BookingSlot::query()->findOrFail((int) $attributes['booking_slot_id']);
                $this->slots->reserve($slot);
            }

            $mode = $attributes['booking_mode'] ?? null;

            if (! $mode instanceof BookingMode) {
                $mode = BookingMode::tryFrom((string) ($mode ?? $this->settings->bookingMode())) ?? BookingMode::Approval;
            }

            // BOTH is a settings-level choice; a booking row records the
            // concrete mode (the schema only accepts APPROVAL or DIRECT).
            if ($mode === BookingMode::Both) {
                $mode = BookingMode::Approval;
            }

            $requiresApproval = $service->requires_approval || $mode !== BookingMode::Direct;
            $status = ! $requiresApproval && $slot !== null ? BookingStatus::Confirmed : BookingStatus::Requested;

            $end = $attributes['requested_end_at'] ?? ($slot?->slot_end_at ?? $start->addMinutes((int) $service->duration_minutes));

            /** @var Booking $booking */
            $booking = Booking::query()->create([
                'customer_id' => $attributes['customer_id'],
                'customer_site_id' => $attributes['customer_site_id'] ?? null,
                'customer_contact_id' => $attributes['customer_contact_id'] ?? null,
                'asset_id' => $attributes['asset_id'] ?? null,
                'branch_id' => $attributes['branch_id'],
                'service_id' => $service->id,
                'service_package_id' => $attributes['service_package_id'] ?? null,
                'booking_slot_id' => $slot?->id,
                'booking_mode' => $mode,
                'status' => $status,
                'source' => $attributes['source'] ?? 'STAFF',
                'priority' => $attributes['priority'] ?? 'NORMAL',
                'requested_start_at' => $start,
                'requested_end_at' => $end,
                'confirmed_start_at' => $status === BookingStatus::Confirmed ? $slot?->slot_start_at : null,
                'confirmed_end_at' => $status === BookingStatus::Confirmed ? $slot?->slot_end_at : null,
                'customer_note' => $attributes['customer_note'] ?? null,
                'internal_note' => $attributes['internal_note'] ?? null,
                'created_by_membership_id' => $attributes['created_by_membership_id'] ?? null,
                'customer_user_id' => $attributes['customer_user_id'] ?? null,
                'created_at' => $this->clock->now(),
            ]);

            $this->recordHistory($booking, null, $status);

            DB::afterCommit(function () use ($booking, $status): void {
                event(new BookingRequested($booking));

                if ($status === BookingStatus::Confirmed) {
                    event(new BookingConfirmed($booking));
                }
            });

            return $booking;
        });
    }

    /**
     * @param  array{requested_start_at?: CarbonImmutable|string, booking_slot_id?: int|null, reason?: string|null}  $data
     */
    public function reschedule(Booking $booking, array $data): Booking
    {
        if (! $booking->canTransitionTo(BookingStatus::Rescheduled)) {
            throw new InvalidTransitionException("Booking in {$booking->status->value} cannot be rescheduled.");
        }

        return DB::transaction(function () use ($booking, $data): Booking {
            $from = $booking->status;
            $slot = $booking->slot;

            if (array_key_exists('booking_slot_id', $data)) {
                if ($slot !== null) {
                    $this->slots->release($slot);
                    $slot = null;
                }

                if ($data['booking_slot_id'] !== null) {
                    /** @var BookingSlot $newSlot */
                    $newSlot = BookingSlot::query()->findOrFail((int) $data['booking_slot_id']);
                    $this->slots->reserve($newSlot);
                    $slot = $newSlot;
                }
            } elseif (isset($data['requested_start_at']) && $slot !== null) {
                $this->slots->release($slot);
                $slot = null;
            }

            $start = isset($data['requested_start_at'])
                ? ($data['requested_start_at'] instanceof CarbonImmutable
                    ? $data['requested_start_at']
                    : CarbonImmutable::parse($data['requested_start_at']))
                : $booking->requested_start_at;

            $booking->booking_slot_id = $slot?->id;
            $booking->requested_start_at = $start;
            $booking->requested_end_at = $slot?->slot_end_at ?? $start->addMinutes((int) $booking->service->duration_minutes);
            $booking->confirmed_start_at = null;
            $booking->confirmed_end_at = null;
            $booking->transitionTo(BookingStatus::Rescheduled);

            $this->recordHistory($booking, $from, BookingStatus::Rescheduled, $data['reason'] ?? null);

            DB::afterCommit(fn (): mixed => event(new BookingRescheduled($booking)));

            return $booking->refresh();
        });
    }

    public function cancel(Booking $booking, string $reason): Booking
    {
        if (trim($reason) === '') {
            throw new ValidationFailedException('A cancellation reason is required.');
        }

        if (! $booking->canTransitionTo(BookingStatus::Cancelled)) {
            throw new InvalidTransitionException("Booking in {$booking->status->value} cannot be cancelled.");
        }

        return DB::transaction(function () use ($booking, $reason): Booking {
            $from = $booking->status;

            if ($booking->slot !== null) {
                $this->slots->release($booking->slot);
                $booking->booking_slot_id = null;
            }

            $booking->cancellation_reason = $reason;
            $booking->transitionTo(BookingStatus::Cancelled);

            $this->recordHistory($booking, $from, BookingStatus::Cancelled, $reason);

            DB::afterCommit(fn (): mixed => event(new BookingCancelled($booking, $reason)));

            return $booking->refresh();
        });
    }

    public function noShow(Booking $booking): Booking
    {
        if (! $booking->canTransitionTo(BookingStatus::NoShow)) {
            throw new InvalidTransitionException("Booking in {$booking->status->value} cannot be marked as a no-show.");
        }

        return DB::transaction(function () use ($booking): Booking {
            $from = $booking->status;
            $booking->transitionTo(BookingStatus::NoShow);

            $this->recordHistory($booking, $from, BookingStatus::NoShow);

            DB::afterCommit(fn (): mixed => event(new BookingNoShow($booking)));

            return $booking->refresh();
        });
    }

    public function confirm(Booking $booking): Booking
    {
        if (! $booking->canTransitionTo(BookingStatus::Confirmed)) {
            throw new InvalidTransitionException("Booking in {$booking->status->value} cannot be confirmed.");
        }

        if ($booking->slot === null) {
            throw new ValidationFailedException('A slot is required before a booking can be confirmed.');
        }

        return DB::transaction(function () use ($booking): Booking {
            $from = $booking->status;
            $slot = $booking->slot;

            $booking->confirmed_start_at = $slot->slot_start_at;
            $booking->confirmed_end_at = $slot->slot_end_at;
            $booking->transitionTo(BookingStatus::Confirmed);

            $this->recordHistory($booking, $from, BookingStatus::Confirmed);

            DB::afterCommit(fn (): mixed => event(new BookingConfirmed($booking)));

            return $booking->refresh();
        });
    }

    private function recordHistory(
        Booking $booking,
        ?BookingStatus $from,
        BookingStatus $to,
        ?string $reason = null,
    ): void {
        BookingStatusHistory::query()->create([
            'booking_id' => $booking->id,
            'from_status' => $from?->value,
            'to_status' => $to->value,
            'reason' => $reason,
            'created_at' => $this->clock->now(),
        ]);
    }
}
