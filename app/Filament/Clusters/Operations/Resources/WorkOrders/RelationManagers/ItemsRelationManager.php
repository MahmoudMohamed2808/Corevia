<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('item_type')
                    ->options([
                        'SERVICE' => 'Service',
                        'PRODUCT' => 'Product',
                        'LABOUR' => 'Labour',
                    ])
                    ->required(),
                Select::make('service_id')
                    ->relationship('service', 'name')
                    ->searchable()
                    ->default(null),
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->default(null),
                TextInput::make('description')
                    ->required(),
                TextInput::make('quantity')
                    ->numeric()
                    ->default(1),
                TextInput::make('unit_price')
                    ->numeric()
                    ->default(0),
                TextInput::make('unit_cost')
                    ->numeric()
                    ->default(null),
                TextInput::make('discount_amount')
                    ->numeric()
                    ->default(0),
                TextInput::make('tax_percent')
                    ->numeric()
                    ->default(0),
                Toggle::make('is_estimate')
                    ->required(),
                Toggle::make('is_billable')
                    ->required(),
                TextInput::make('sort_order')
                    ->numeric()
                    ->default(0),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                TextColumn::make('item_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('description')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('service.name')
                    ->searchable(),
                TextColumn::make('product.name')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('unit_price')
                    ->money()
                    ->sortable(),
                TextColumn::make('tax_percent')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('is_estimate')
                    ->boolean(),
                IconColumn::make('is_billable')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('item_type')
                    ->options([
                        'SERVICE' => 'Service',
                        'PRODUCT' => 'Product',
                        'LABOUR' => 'Labour',
                    ]),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
