<?php

namespace App\Filament\Clusters\Purchasing\Resources\SupplierInvoices\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class SupplierInvoiceForm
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
                Select::make('purchase_order_id')
                    ->relationship('purchaseOrder', 'order_number')
                    ->searchable()
                    ->preload(),
                Select::make('goods_receipt_id')
                    ->relationship('receipt', 'receipt_number')
                    ->searchable()
                    ->preload(),
                TextInput::make('supplier_invoice_number')
                    ->required(),
                TextInput::make('currency_id')
                    ->required()
                    ->numeric(),
                TextInput::make('exchange_rate')
                    ->required()
                    ->numeric()
                    ->default(1.0),
                DatePicker::make('issue_date')
                    ->required(),
                DatePicker::make('due_date'),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
