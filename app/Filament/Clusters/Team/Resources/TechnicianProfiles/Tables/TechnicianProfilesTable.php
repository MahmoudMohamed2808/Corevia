<?php

namespace App\Filament\Clusters\Team\Resources\TechnicianProfiles\Tables;

use App\Enums\AvailabilityStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class TechnicianProfilesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('employee.display_name')
                    ->searchable(),
                TextColumn::make('technician_code')
                    ->searchable(),
                IconColumn::make('can_receive_assignments')
                    ->boolean(),
                TextColumn::make('availability_status')
                    ->badge()
                    ->formatStateUsing(fn (AvailabilityStatus|string|null $state): ?string => $state instanceof AvailabilityStatus
                        ? $state->label()
                        : ($state === null ? null : (AvailabilityStatus::labels()[$state] ?? $state)))
                    ->color(fn (AvailabilityStatus|string|null $state): string => $state instanceof AvailabilityStatus
                        ? $state->color()
                        : (AvailabilityStatus::colors()[$state] ?? 'gray'))
                    ->searchable(),
                TextColumn::make('max_open_jobs')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('service_radius_km')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('availability_status')
                    ->options(AvailabilityStatus::labels()),
                TernaryFilter::make('can_receive_assignments'),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
