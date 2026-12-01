<?php

namespace App\Filament\Clusters\Customers\Resources\Customers\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('address_type')
                    ->options([
                        'BILLING' => 'Billing',
                        'SHIPPING' => 'Shipping',
                        'SERVICE' => 'Service',
                    ])
                    ->default('BILLING')
                    ->required(),
                TextInput::make('country_id')
                    ->numeric()
                    ->default(null),
                TextInput::make('city')
                    ->default(null),
                TextInput::make('area')
                    ->default(null),
                Textarea::make('address')
                    ->required()
                    ->columnSpanFull(),
                TextInput::make('postal_code')
                    ->default(null),
                Toggle::make('is_default')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('address')
            ->columns([
                TextColumn::make('address_type')
                    ->badge()
                    ->searchable(),
                TextColumn::make('address')
                    ->searchable()
                    ->limit(50),
                TextColumn::make('city')
                    ->searchable(),
                TextColumn::make('area')
                    ->searchable(),
                TextColumn::make('postal_code')
                    ->searchable(),
                IconColumn::make('is_default')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('address_type')
                    ->options([
                        'BILLING' => 'Billing',
                        'SHIPPING' => 'Shipping',
                        'SERVICE' => 'Service',
                    ]),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
