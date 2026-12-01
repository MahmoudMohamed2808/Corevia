<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LinesRelationManager extends RelationManager
{
    protected static string $relationship = 'lines';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('line_type')
                    ->options([
                        'SERVICE' => 'Service',
                        'PART' => 'Part',
                        'DISCOUNT' => 'Discount',
                        'CREDIT' => 'Credit',
                    ])
                    ->required(),
                Select::make('service_id')
                    ->relationship('service', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('product_id')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('work_order_item_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('description')
                    ->required(),
                TextInput::make('quantity')
                    ->numeric()
                    ->default(1)
                    ->required(),
                TextInput::make('unit_price')
                    ->numeric()
                    ->default(0.0)
                    ->prefix('EGP')
                    ->required(),
                TextInput::make('discount_amount')
                    ->numeric()
                    ->default(0.0)
                    ->prefix('EGP'),
                Select::make('tax_rate_id')
                    ->relationship('taxRate', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('tax_percent')
                    ->numeric()
                    ->default(0.0)
                    ->suffix('%'),
                TextInput::make('tax_amount')
                    ->numeric()
                    ->default(0.0)
                    ->prefix('EGP'),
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
                TextColumn::make('description')
                    ->searchable(),
                TextColumn::make('line_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('service.name')
                    ->searchable(),
                TextColumn::make('product.name')
                    ->searchable(),
                TextColumn::make('quantity')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('unit_price')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('discount_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('tax_rate.name')
                    ->searchable(),
                TextColumn::make('tax_percent')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('tax_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('line_total')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('sort_order')
                    ->numeric()
                    ->sortable(),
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
