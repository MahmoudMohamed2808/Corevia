<?php

namespace App\Filament\Clusters\Finance\Resources\CustomerPayments\Schemas;

use App\Enums\PaymentStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class CustomerPaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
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
                Select::make('method')
                    ->options([
                        'CASH' => 'Cash',
                        'BANK_TRANSFER' => 'Bank transfer',
                        'CHEQUE' => 'Cheque',
                        'ONLINE' => 'Online',
                        'OTHER' => 'Other',
                    ])
                    ->default('CASH')
                    ->required(),
                TextInput::make('reference')
                    ->default(null),
                DateTimePicker::make('received_at')
                    ->required()
                    ->default(now()),
                Select::make('status')
                    ->options(PaymentStatus::class)
                    ->default(PaymentStatus::Draft->value)
                    ->hidden(fn (?Model $record): bool => $record === null)
                    ->disabled()
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
