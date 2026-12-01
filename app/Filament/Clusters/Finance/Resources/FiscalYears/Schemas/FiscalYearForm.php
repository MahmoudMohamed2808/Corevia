<?php

namespace App\Filament\Clusters\Finance\Resources\FiscalYears\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class FiscalYearForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                DatePicker::make('starts_on')
                    ->required(),
                DatePicker::make('ends_on')
                    ->required(),
                Select::make('status')
                    ->options([
                        'OPEN' => 'Open',
                        'CLOSED' => 'Closed',
                    ])
                    ->default('OPEN')
                    ->hidden(fn (?Model $record): bool => $record === null)
                    ->disabled()
                    ->required(),
            ]);
    }
}
