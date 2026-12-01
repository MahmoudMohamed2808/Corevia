<?php

namespace App\Filament\Clusters\Finance\Resources\JournalEntries\RelationManagers;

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
                TextInput::make('line_number')
                    ->numeric()
                    ->required(),
                Select::make('account_id')
                    ->relationship('account', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('debit_amount')
                    ->numeric()
                    ->default(0.0)
                    ->prefix('EGP'),
                TextInput::make('credit_amount')
                    ->numeric()
                    ->default(0.0)
                    ->prefix('EGP'),
                TextInput::make('description')
                    ->default(null),
                Select::make('cost_center_id')
                    ->relationship('costCenter', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('work_order_id')
                    ->relationship('workOrder', 'id')
                    ->searchable()
                    ->default(null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                TextColumn::make('line_number')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('account.name')
                    ->searchable(),
                TextColumn::make('debit_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('credit_amount')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('description')
                    ->searchable(),
                TextColumn::make('costCenter.name')
                    ->searchable(),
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
