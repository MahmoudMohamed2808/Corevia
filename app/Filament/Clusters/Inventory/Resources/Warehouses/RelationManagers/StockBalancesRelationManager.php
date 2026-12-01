<?php

namespace App\Filament\Clusters\Inventory\Resources\Warehouses\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StockBalancesRelationManager extends RelationManager
{
    protected static string $relationship = 'balances';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product.name')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Product')
                    ->searchable(),
                TextColumn::make('product.sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('location.code')
                    ->label('Location')
                    ->searchable(),
                TextColumn::make('variant.sku')
                    ->label('Variant SKU')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('reserved_quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('last_movement_at')
                    ->dateTime()
                    ->sortable(),
            ]);
    }
}
