<?php

namespace App\Filament\Clusters\Operations\Resources\Bookings\Pages;

use App\Filament\Clusters\Operations\Resources\Bookings\BookingResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBooking extends CreateRecord
{
    protected static string $resource = BookingResource::class;
}
