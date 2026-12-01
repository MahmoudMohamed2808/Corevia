<?php

namespace App\Filament\Clusters\Assets\Resources\Manufacturers\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ManufacturerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('country_id')
                    ->integer(),
                TextInput::make('website')
                    ->url(),
                TextInput::make('support_phone')
                    ->tel(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
