<?php

namespace App\Filament\Clusters\Inventory\Resources\ProductCategories\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('sku')
                    ->label('SKU')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('uom.name')
                    ->label('UOM')
                    ->searchable(),
                TextColumn::make('selling_price')
                    ->money(),
                IconColumn::make('is_active')
                    ->boolean(),
            ]);
    }
}
