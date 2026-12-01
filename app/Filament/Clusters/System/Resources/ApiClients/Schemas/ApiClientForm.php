<?php

namespace App\Filament\Clusters\System\Resources\ApiClients\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ApiClientForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('client_key')
                    ->required(),
                Textarea::make('abilities')
                    ->json()
                    ->columnSpanFull(),
                Textarea::make('allowed_ips')
                    ->json()
                    ->columnSpanFull(),
                TextInput::make('rate_limit_per_minute')
                    ->required()
                    ->numeric()
                    ->default(60),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
                DateTimePicker::make('expires_at'),
            ]);
    }
}
