<?php

namespace App\Filament\Clusters\Operations\Resources\Bookings\RelationManagers;

use App\Enums\BookingStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StatusHistoryRelationManager extends RelationManager
{
    protected static string $relationship = 'statusHistory';

    public function form(Schema $schema): Schema
    {
        // Status transitions are recorded by the booking state machine and
        // must never be edited from the panel.
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('to_status')
            ->columns([
                TextColumn::make('from_status')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus|string|null $state): ?string => $state instanceof BookingStatus
                        ? $state->label()
                        : ($state === null ? null : (BookingStatus::labels()[$state] ?? $state)))
                    ->color(fn (BookingStatus|string|null $state): string => $state instanceof BookingStatus
                        ? $state->color()
                        : (BookingStatus::colors()[$state] ?? 'gray')),
                TextColumn::make('to_status')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus|string|null $state): ?string => $state instanceof BookingStatus
                        ? $state->label()
                        : ($state === null ? null : (BookingStatus::labels()[$state] ?? $state)))
                    ->color(fn (BookingStatus|string|null $state): string => $state instanceof BookingStatus
                        ? $state->color()
                        : (BookingStatus::colors()[$state] ?? 'gray')),
                TextColumn::make('reason')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
