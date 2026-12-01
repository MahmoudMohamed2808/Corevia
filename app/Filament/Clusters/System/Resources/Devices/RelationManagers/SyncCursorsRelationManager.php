<?php

namespace App\Filament\Clusters\System\Resources\Devices\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SyncCursorsRelationManager extends RelationManager
{
    protected static string $relationship = 'cursors';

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
            ->recordTitleAttribute('resource_type')
            ->defaultSort('resource_type')
            ->columns([
                TextColumn::make('resource_type')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('last_server_sequence')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_synced_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
