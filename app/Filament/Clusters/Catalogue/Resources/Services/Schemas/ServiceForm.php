<?php

namespace App\Filament\Clusters\Catalogue\Resources\Services\Schemas;

use App\Enums\ServiceType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ServiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('service_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Textarea::make('description')
                    ->default(null)
                    ->columnSpanFull(),
                Select::make('service_type')
                    ->options(ServiceType::labels())
                    ->required(),
                TextInput::make('base_price')
                    ->required()
                    ->numeric()
                    ->default(0.0)
                    ->prefix('$'),
                Select::make('tax_rate_id')
                    ->relationship('taxRate', 'name')
                    ->default(null),
                TextInput::make('duration_minutes')
                    ->required()
                    ->numeric()
                    ->default(60),
                TextInput::make('required_skill_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('required_specialty_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('default_checklist_template_id')
                    ->numeric()
                    ->default(null),
                Toggle::make('requires_asset')
                    ->required(),
                Toggle::make('requires_approval'),
                Toggle::make('is_bookable')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
            ]);
    }
}
