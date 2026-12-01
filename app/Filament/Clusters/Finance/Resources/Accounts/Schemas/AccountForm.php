<?php

namespace App\Filament\Clusters\Finance\Resources\Accounts\Schemas;

use App\Enums\AccountType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->relationship('parent', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Select::make('account_type')
                    ->options(AccountType::class)
                    ->required(),
                Select::make('normal_balance')
                    ->options([
                        'DEBIT' => 'Debit',
                        'CREDIT' => 'Credit',
                    ])
                    ->required(),
                Toggle::make('is_control')
                    ->required(),
                Toggle::make('is_postable')
                    ->required(),
                TextInput::make('currency_id')
                    ->numeric()
                    ->default(null),
                Toggle::make('is_active')
                    ->required(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
