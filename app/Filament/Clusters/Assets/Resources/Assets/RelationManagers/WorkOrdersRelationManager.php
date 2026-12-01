<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\RelationManagers;

use App\Enums\WorkOrderStatus;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WorkOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'workOrders';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('work_order_number')
            ->columns([
                TextColumn::make('work_order_number')
                    ->label('Number')
                    ->searchable(),
                TextColumn::make('work_type')
                    ->badge(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn ($state): string => $state instanceof WorkOrderStatus ? $state->color() : 'gray'),
                TextColumn::make('scheduled_start_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('priority')
                    ->badge(),
            ])
            ->defaultSort('scheduled_start_at', 'desc');
    }
}
