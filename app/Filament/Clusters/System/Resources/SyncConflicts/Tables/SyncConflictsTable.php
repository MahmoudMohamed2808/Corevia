<?php

namespace App\Filament\Clusters\System\Resources\SyncConflicts\Tables;

use App\Enums\ConflictStatus;
use App\Filament\Clusters\System\Resources\SyncConflicts\SyncConflictResource;
use App\Models\SyncConflict;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SyncConflictsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->sortable(),
                TextColumn::make('sync_operation_id')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('entity_type')
                    ->searchable(),
                TextColumn::make('entity_public_id')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('conflict_type')
                    ->searchable(),
                TextColumn::make('resolution_strategy')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (ConflictStatus $state): string => $state->label())
                    ->color(fn (ConflictStatus $state): string => $state->color())
                    ->searchable(),
                TextColumn::make('resolved_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ConflictStatus::class),
                SelectFilter::make('conflict_type'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn (SyncConflict $record): string => SyncConflictResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
