<?php

use App\Enums\BookingStatus;
use App\Exceptions\Domain\InsufficientCapacityException;
use App\Exceptions\Domain\InvalidTransitionException;
use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Tenant;
use App\Services\Booking\BookingService;
use App\Services\Booking\SlotService;

it('reserves a slot atomically and does not overbook it', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $slot = BookingSlot::factory()->create(['capacity' => 1, 'booked_count' => 0]);
    $slots = app(SlotService::class);

    expect($slots->reserve($slot)->booked_count)->toBe(1);

    expect(fn () => $slots->reserve($slot))->toThrow(InsufficientCapacityException::class);

    expect($slot->refresh()->booked_count)->toBe(1);
});

it('rejects confirming a booking that is already cancelled', function (): void {
    $tenant = Tenant::factory()->create();
    $this->activateTenant($tenant);

    $booking = Booking::factory()->cancelled()->create([
        'booking_number' => 'BK-TEST-0001',
        'status' => BookingStatus::Cancelled,
    ]);

    expect(fn () => app(BookingService::class)->confirm($booking))
        ->toThrow(InvalidTransitionException::class);

    expect($booking->refresh()->status)->toBe(BookingStatus::Cancelled);
});
