<?php

namespace App\Filament\Clusters\System\Resources\Webhooks\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class WebhookForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('url')
                    ->url()
                    ->required(),
                Textarea::make('events')
                    ->json()
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('secret')
                    ->required()
                    ->password()
                    ->revealable(),
                Toggle::make('is_active')
                    ->required()
                    ->default(true),
            ]);
    }
}
