<?php

namespace App\Filament\Clusters\Catalogue\Resources\TaxRates\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class TaxRateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                TextInput::make('tax_type')
                    ->required()
                    ->default('VAT'),
                TextInput::make('rate_percent')
                    ->required()
                    ->numeric()
                    ->suffix('%'),
                Toggle::make('is_inclusive')
                    ->required(),
                Toggle::make('is_default')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
                DatePicker::make('effective_from'),
                DatePicker::make('effective_until'),
            ]);
    }
}
