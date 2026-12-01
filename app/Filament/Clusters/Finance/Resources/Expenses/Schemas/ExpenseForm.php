<?php

namespace App\Filament\Clusters\Finance\Resources\Expenses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class ExpenseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('expense_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->required(),
                Select::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                Select::make('work_order_id')
                    ->relationship('workOrder', 'id')
                    ->searchable()
                    ->default(null),
                TextInput::make('currency_id')
                    ->required()
                    ->numeric(),
                TextInput::make('exchange_rate')
                    ->required()
                    ->numeric()
                    ->default(1.0),
                TextInput::make('amount')
                    ->required()
                    ->numeric()
                    ->prefix('EGP'),
                TextInput::make('tax_amount')
                    ->numeric()
                    ->default(0.0)
                    ->prefix('EGP'),
                Select::make('payment_method')
                    ->options([
                        'CASH' => 'Cash',
                        'BANK_TRANSFER' => 'Bank transfer',
                        'CHEQUE' => 'Cheque',
                        'ONLINE' => 'Online',
                        'OTHER' => 'Other',
                    ])
                    ->default('CASH'),
                TextInput::make('description')
                    ->default(null),
                TextInput::make('receipt_attachment_id')
                    ->numeric()
                    ->default(null),
                Select::make('status')
                    ->options([
                        'DRAFT' => 'Draft',
                        'APPROVED' => 'Approved',
                        'PAID' => 'Paid',
                    ])
                    ->default('DRAFT')
                    ->hidden(fn (?Model $record): bool => $record === null)
                    ->disabled()
                    ->required(),
            ]);
    }
}
