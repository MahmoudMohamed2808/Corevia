<?php

namespace App\Filament\Clusters\Inventory\Resources\Warehouses\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TransfersRelationManager extends RelationManager
{
    protected static string $relationship = 'transfers';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('transfer_number')
            ->columns([
                TextColumn::make('transfer_number')
                    ->label('Number')
                    ->searchable(),
                TextColumn::make('toWarehouse.name')
                    ->label('To warehouse')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('requested_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('completed_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('requested_at', 'desc');
    }
}
