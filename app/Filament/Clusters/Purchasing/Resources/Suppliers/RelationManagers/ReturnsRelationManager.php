<?php

namespace App\Filament\Clusters\Purchasing\Resources\Suppliers\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ReturnsRelationManager extends RelationManager
{
    protected static string $relationship = 'returns';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('suppliers.view') ?? false;
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('return_number')
            ->defaultSort('returned_at', 'desc')
            ->columns([
                TextColumn::make('return_number')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('reason')
                    ->searchable(),
                TextColumn::make('total')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge(),
                TextColumn::make('returned_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
