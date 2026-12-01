<?php

namespace App\Filament\Clusters\System\Resources\Devices\RelationManagers;

use App\Enums\SyncStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SyncBatchesRelationManager extends RelationManager
{
    protected static string $relationship = 'batches';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('devices.view') ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('batch_uuid')
            ->defaultSort('received_at', 'desc')
            ->columns([
                TextColumn::make('batch_uuid')
                    ->searchable()
                    ->copyable(),
                TextColumn::make('operation_count')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (SyncStatus $state): string => $state->label())
                    ->color(fn (SyncStatus $state): string => $state->color()),
                TextColumn::make('received_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('processed_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
