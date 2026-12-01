<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class PartsLowStock extends BaseWidget
{
    protected function getTableQuery(): Builder
    {
        return Product::query()
            ->where('is_active', true)
            ->whereColumn('reorder_level', '>', 0)
            ->orderBy('reorder_level');
    }

    public function table(Table $table): Table
    {
        return $table
            ->query($this->getTableQuery())
            ->columns([
                TextColumn::make('name')->searchable(),
                TextColumn::make('sku'),
                TextColumn::make('reorder_level')->label('Reorder at'),
                TextColumn::make('selling_price')->money('EGP'),
            ]);
    }
}
