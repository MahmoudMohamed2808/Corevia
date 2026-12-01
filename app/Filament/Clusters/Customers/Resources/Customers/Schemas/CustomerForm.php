<?php

namespace App\Filament\Clusters\Customers\Resources\Customers\Schemas;

use App\Enums\CustomerKind;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_type_id')
                    ->relationship('type', 'name')
                    ->default(null),
                Select::make('kind')
                    ->options(CustomerKind::labels())
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('legal_name')
                    ->default(null),
                TextInput::make('tax_registration_number')
                    ->default(null),
                TextInput::make('phone')
                    ->tel()
                    ->default(null),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->default(null),
                TextInput::make('national_id')
                    ->default(null),
                TextInput::make('credit_limit')
                    ->numeric()
                    ->default(null),
                TextInput::make('payment_terms_days')
                    ->required()
                    ->numeric()
                    ->default(0),
                TextInput::make('default_branch_id')
                    ->numeric()
                    ->default(null),
                Select::make('status')
                    ->options([
                        'ACTIVE' => 'Active',
                        'INACTIVE' => 'Inactive',
                        'BLOCKED' => 'Blocked',
                    ])
                    ->default('ACTIVE')
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
