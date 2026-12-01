<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Events\BookingApproved;
use App\Events\BookingRejected;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Booking;
use App\Models\BookingApproval;
use App\Models\BookingStatusHistory;
use App\Models\TenantMembership;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;

class BookingApprovalService
{
    public function __construct(protected ClockService $clock) {}

    public function approve(Booking $booking, TenantMembership $decidedBy, ?string $reason = null): BookingApproval
    {
        $this->assertApprovable($booking);
        $this->assertNoExistingDecision($booking);

        return DB::transaction(function () use ($booking, $decidedBy): BookingApproval {
            $from = $booking->status;

            /** @var BookingApproval $approval */
            $approval = BookingApproval::query()->create([
                'booking_id' => $booking->id,
                'decision' => 'APPROVED',
                'reason' => null,
                'decided_by_membership_id' => $decidedBy->id,
                'decided_at' => $this->clock->now(),
                'created_at' => $this->clock->now(),
            ]);

            $booking->transitionTo(BookingStatus::Approved);
            $booking->approved_at = $this->clock->now();
            $booking->approved_by_membership_id = $decidedBy->id;
            $booking->save();

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => $from->value,
                'to_status' => BookingStatus::Approved->value,
                'reason' => null,
                'changed_by_membership_id' => $decidedBy->id,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new BookingApproved($booking)));

            return $approval;
        });
    }

    public function reject(Booking $booking, TenantMembership $decidedBy, string $reason): BookingApproval
    {
        $this->assertReason($reason);
        $this->assertApprovable($booking);
        $this->assertNoExistingDecision($booking);

        return DB::transaction(function () use ($booking, $decidedBy, $reason): BookingApproval {
            $from = $booking->status;

            /** @var BookingApproval $approval */
            $approval = BookingApproval::query()->create([
                'booking_id' => $booking->id,
                'decision' => 'REJECTED',
                'reason' => $reason,
                'decided_by_membership_id' => $decidedBy->id,
                'decided_at' => $this->clock->now(),
                'created_at' => $this->clock->now(),
            ]);

            $booking->cancellation_reason = $reason;
            $booking->transitionTo(BookingStatus::Cancelled);

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => $from->value,
                'to_status' => BookingStatus::Cancelled->value,
                'reason' => $reason,
                'changed_by_membership_id' => $decidedBy->id,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new BookingRejected($booking, $reason)));

            return $approval;
        });
    }

    public function assertReason(?string $reason): void
    {
        if ($reason === null || trim($reason) === '') {
            throw new ValidationFailedException('A rejection reason is required.');
        }
    }

    private function assertApprovable(Booking $booking): void
    {
        if (! in_array($booking->status, [BookingStatus::Requested, BookingStatus::Rescheduled], true)) {
            throw new InvalidTransitionException("Booking in {$booking->status->value} cannot be approved or rejected.");
        }
    }

    private function assertNoExistingDecision(Booking $booking): void
    {
        if (BookingApproval::query()->where('booking_id', $booking->id)->exists()) {
            throw new DuplicateOperationException('This booking already has an approval decision.');
        }
    }
}
