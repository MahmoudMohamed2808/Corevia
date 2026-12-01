<?php

namespace App\Services\Booking;

use App\Enums\BookingStatus;
use App\Enums\Priority;
use App\Enums\WorkOrderStatus;
use App\Enums\WorkOrderType;
use App\Events\BookingConverted;
use App\Exceptions\Domain\DuplicateOperationException;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\Booking;
use App\Models\BookingStatusHistory;
use App\Models\WorkOrder;
use App\Services\Support\ClockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BookingConversionService
{
    public function __construct(protected ClockService $clock) {}

    /**
     * Converts a confirmed booking into a draft work order in one transaction.
     * The event is published only after the transaction commits.
     */
    public function convertToWorkOrder(Booking $booking): WorkOrder
    {
        if ($booking->status === BookingStatus::Converted) {
            throw new DuplicateOperationException('This booking has already been converted.');
        }

        if (! $booking->canTransitionTo(BookingStatus::Converted)) {
            throw new InvalidTransitionException("Booking in {$booking->status->value} cannot be converted; confirm it first.");
        }

        return DB::transaction(function () use ($booking): WorkOrder {
            $from = $booking->status;
            $service = $booking->service;
            $serviceType = $service->service_type;

            /** @var WorkOrder $workOrder */
            $workOrder = WorkOrder::query()->create([
                'public_id' => (string) Str::ulid(),
                'booking_id' => $booking->id,
                'customer_id' => $booking->customer_id,
                'customer_site_id' => $booking->customer_site_id,
                'asset_id' => $booking->asset_id,
                'customer_agreement_id' => null,
                'branch_id' => $booking->branch_id,
                'service_id' => $booking->service_id,
                'service_package_id' => $booking->service_package_id,
                'work_type' => WorkOrderType::tryFrom($serviceType->value) ?? WorkOrderType::Repair,
                'priority' => $booking->priority ?? Priority::Normal,
                'status' => WorkOrderStatus::Draft,
                'source' => 'BOOKING',
                'is_warranty' => false,
                'scheduled_start_at' => $booking->confirmed_start_at ?? $booking->requested_start_at,
                'scheduled_end_at' => $booking->confirmed_end_at ?? $booking->requested_end_at,
                'description' => $booking->customer_note,
                'internal_note' => $booking->internal_note,
                'estimated_total' => null,
                'actual_total' => null,
                'created_by_membership_id' => $booking->created_by_membership_id,
                'created_at' => $this->clock->now(),
            ]);

            $booking->converted_at = $this->clock->now();
            $booking->transitionTo(BookingStatus::Converted);

            BookingStatusHistory::query()->create([
                'booking_id' => $booking->id,
                'from_status' => $from->value,
                'to_status' => BookingStatus::Converted->value,
                'reason' => 'Converted to work order '.$workOrder->work_order_number,
                'created_at' => $this->clock->now(),
            ]);

            DB::afterCommit(fn (): mixed => event(new BookingConverted($booking, $workOrder)));

            return $workOrder;
        });
    }
}
