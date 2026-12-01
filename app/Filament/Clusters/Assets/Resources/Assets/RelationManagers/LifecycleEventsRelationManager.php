<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LifecycleEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'lifecycleEvents';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('event_type')
            ->columns([
                TextColumn::make('event_type')
                    ->badge(),
                TextColumn::make('occurred_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('fromCustomer.name')
                    ->label('From customer')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('toCustomer.name')
                    ->label('To customer')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('notes')
                    ->limit(50)
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('occurred_at', 'desc');
    }
}
