<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\Schemas;

use App\Enums\AssetStatus;
use App\Enums\OwnershipType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AssetForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('asset_code')
                    ->required(),
                Select::make('customer_id')
                    ->relationship('customer', 'name')
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('customer_site_id')
                    ->relationship('site', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('asset_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                Select::make('asset_model_id')
                    ->relationship('model', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('serial_number'),
                TextInput::make('name'),
                Select::make('ownership')
                    ->options(OwnershipType::labels())
                    ->default(OwnershipType::Customer->value)
                    ->required(),
                TextInput::make('location_note'),
                DatePicker::make('installed_at'),
                DatePicker::make('purchased_at'),
                TextInput::make('purchase_cost')
                    ->numeric()
                    ->prefix('$'),
                DatePicker::make('warranty_starts_at'),
                DatePicker::make('warranty_ends_at'),
                TextInput::make('expected_life_months')
                    ->integer(),
                Select::make('status')
                    ->options(AssetStatus::labels())
                    ->default(AssetStatus::Active->value)
                    ->required(),
                Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }
}
