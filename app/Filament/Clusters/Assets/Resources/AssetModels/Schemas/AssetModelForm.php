<?php

namespace App\Filament\Clusters\Assets\Resources\AssetModels\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class AssetModelForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('manufacturer_id')
                    ->relationship('manufacturer', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('asset_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('model_number')
                    ->required(),
                TextInput::make('name'),
                TextInput::make('expected_life_months')
                    ->integer(),
                TextInput::make('warranty_months')
                    ->integer(),
                Textarea::make('specs')
                    ->formatStateUsing(fn ($state): ?string => is_array($state) ? (json_encode($state, JSON_PRETTY_PRINT) ?: null) : $state)
                    ->dehydrateStateUsing(fn ($state): ?array => filled($state) ? json_decode($state, true) : null)
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }
}
