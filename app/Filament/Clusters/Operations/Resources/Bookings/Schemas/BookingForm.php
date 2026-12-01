<?php

namespace App\Filament\Clusters\Operations\Resources\Bookings\Schemas;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Enums\Priority;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BookingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('status')
                    ->label('Status (managed by the workflow)')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus|string|null $state): ?string => $state instanceof BookingStatus
                        ? $state->label()
                        : ($state === null ? null : (BookingStatus::labels()[$state] ?? $state)))
                    ->color(fn (BookingStatus|string|null $state): string => $state instanceof BookingStatus
                        ? $state->color()
                        : (BookingStatus::colors()[$state] ?? 'gray')),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('customer_site_id')
                    ->relationship('site', 'name')
                    ->searchable()
                    ->default(null),
                Select::make('customer_contact_id')
                    ->relationship('contact', 'name')
                    ->searchable()
                    ->default(null),
                TextInput::make('asset_id')
                    ->numeric()
                    ->default(null),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('service_id')
                    ->relationship('service', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('service_package_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('booking_slot_id')
                    ->numeric()
                    ->default(null),
                Select::make('booking_mode')
                    ->options(BookingMode::labels())
                    ->required(),
                TextInput::make('source')
                    ->required()
                    ->default('STAFF'),
                Select::make('priority')
                    ->options(Priority::labels())
                    ->default(Priority::Normal->value)
                    ->required(),
                DateTimePicker::make('requested_start_at')
                    ->required(),
                DateTimePicker::make('requested_end_at'),
                Textarea::make('customer_note')
                    ->default(null)
                    ->columnSpanFull(),
                Textarea::make('internal_note')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
