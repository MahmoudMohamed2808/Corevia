<?php

namespace App\Filament\Clusters\Purchasing\Resources\PurchaseOrders\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class PurchaseOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('warehouse_id')
                    ->relationship('warehouse', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),
                Select::make('purchase_request_id')
                    ->relationship('request', 'id')
                    ->searchable()
                    ->preload(),
                TextInput::make('currency_id')
                    ->required()
                    ->numeric(),
                TextInput::make('exchange_rate')
                    ->required()
                    ->numeric()
                    ->default(1.0),
                DatePicker::make('order_date')
                    ->required(),
                DatePicker::make('expected_date'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
