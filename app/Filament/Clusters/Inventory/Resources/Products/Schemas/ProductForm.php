<?php

namespace App\Filament\Clusters\Inventory\Resources\Products\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('uom_id')
                    ->relationship('uom', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('tax_rate_id')
                    ->integer(),
                TextInput::make('sku')
                    ->label('SKU')
                    ->required(),
                TextInput::make('barcode'),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->columnSpanFull(),
                TextInput::make('product_type')
                    ->required()
                    ->default('PART'),
                TextInput::make('manufacturer_id')
                    ->integer(),
                TextInput::make('cost_price')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('$'),
                TextInput::make('selling_price')
                    ->required()
                    ->numeric()
                    ->default(0)
                    ->prefix('$'),
                Toggle::make('is_stockable')
                    ->required(),
                Toggle::make('is_serialized')
                    ->required(),
                TextInput::make('reorder_level')
                    ->numeric(),
                TextInput::make('reorder_quantity')
                    ->numeric(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
