<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerInvoices\Schemas;

use App\Enums\DocumentType;
use App\Enums\InvoiceStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class CustomerInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('document_type')
                    ->options(DocumentType::class)
                    ->default(DocumentType::Invoice->value)
                    ->required(),
                Select::make('parent_invoice_id')
                    ->relationship('parent', 'document_number')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('customer_site_id')
                    ->numeric()
                    ->default(null),
                Select::make('work_order_id')
                    ->relationship('workOrder', 'id')
                    ->searchable()
                    ->default(null),
                Select::make('booking_id')
                    ->relationship('booking', 'id')
                    ->searchable()
                    ->default(null),
                TextInput::make('customer_agreement_id')
                    ->numeric()
                    ->default(null),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->required(),
                TextInput::make('currency_id')
                    ->required()
                    ->numeric(),
                TextInput::make('exchange_rate')
                    ->required()
                    ->numeric()
                    ->default(1.0),
                Select::make('status')
                    ->options(InvoiceStatus::class)
                    ->default(InvoiceStatus::Draft->value)
                    ->hidden(fn (?Model $record): bool => $record === null)
                    ->disabled()
                    ->required(),
                DatePicker::make('issue_date')
                    ->required(),
                DatePicker::make('due_date'),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
