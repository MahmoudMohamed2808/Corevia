<?php

namespace App\Filament\Clusters\Finance\Resources\JournalEntries\Schemas;

use App\Enums\JournalStatus;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class JournalEntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('entry_date')
                    ->required(),
                Select::make('accounting_period_id')
                    ->relationship('period', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('source_type')
                    ->required(),
                TextInput::make('source_public_id')
                    ->default(null),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull(),
                Select::make('currency_id')
                    ->relationship('currency', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                TextInput::make('exchange_rate')
                    ->required()
                    ->numeric()
                    ->default(1.0),
                Select::make('status')
                    ->options(JournalStatus::class)
                    ->default(JournalStatus::Draft->value)
                    ->hidden(fn (?Model $record): bool => $record === null)
                    ->disabled()
                    ->required(),
                Select::make('reversal_of_entry_id')
                    ->relationship('reversalOf', 'entry_number')
                    ->searchable()
                    ->default(null),
            ]);
    }
}
