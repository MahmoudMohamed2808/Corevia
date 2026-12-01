<?php

namespace App\Filament\Clusters\Operations\Resources\Bookings\Tables;

use App\Enums\BookingMode;
use App\Enums\BookingStatus;
use App\Enums\Priority;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BookingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('booking_number')
                    ->label('Number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('site.name')
                    ->label('Site')
                    ->searchable(),
                TextColumn::make('branch.name')
                    ->searchable(),
                TextColumn::make('service.name')
                    ->searchable(),
                TextColumn::make('booking_mode')
                    ->badge()
                    ->formatStateUsing(fn (BookingMode|string|null $state): ?string => $state instanceof BookingMode
                        ? $state->label()
                        : ($state === null ? null : (BookingMode::labels()[$state] ?? $state)))
                    ->color(fn (BookingMode|string|null $state): string => $state instanceof BookingMode
                        ? $state->color()
                        : (BookingMode::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (BookingStatus|string|null $state): ?string => $state instanceof BookingStatus
                        ? $state->label()
                        : ($state === null ? null : (BookingStatus::labels()[$state] ?? $state)))
                    ->color(fn (BookingStatus|string|null $state): string => $state instanceof BookingStatus
                        ? $state->color()
                        : (BookingStatus::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('priority')
                    ->badge()
                    ->formatStateUsing(fn (Priority|string|null $state): ?string => $state instanceof Priority
                        ? $state->label()
                        : ($state === null ? null : (Priority::labels()[$state] ?? $state)))
                    ->color(fn (Priority|string|null $state): string => $state instanceof Priority
                        ? $state->color()
                        : (Priority::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('source')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('requested_start_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('requested_end_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('confirmed_start_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('confirmed_end_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(BookingStatus::labels()),
                SelectFilter::make('priority')
                    ->options(Priority::labels()),
                SelectFilter::make('booking_mode')
                    ->options(BookingMode::labels()),
                SelectFilter::make('customer_id')
                    ->label('Customer')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('branch_id')
                    ->label('Branch')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload(),
                Filter::make('requested_start_at')
                    ->label('Requested date range')
                    ->form([
                        DatePicker::make('from'),
                        DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('requested_start_at', '>=', $date),
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $query, $date): Builder => $query->whereDate('requested_start_at', '<=', $date),
                            );
                    }),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
