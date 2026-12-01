<?php

namespace App\Filament\Clusters\Catalogue\Resources\ServiceCategories\RelationManagers;

use App\Enums\ServiceType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ServicesRelationManager extends RelationManager
{
    protected static string $relationship = 'services';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->required(),
                TextInput::make('name')
                    ->required(),
                Select::make('service_type')
                    ->options(ServiceType::labels())
                    ->required(),
                TextInput::make('base_price')
                    ->required()
                    ->numeric()
                    ->default(0.0),
                TextInput::make('duration_minutes')
                    ->required()
                    ->numeric()
                    ->default(60),
                Toggle::make('is_bookable')
                    ->required(),
                Toggle::make('is_active')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('code')
                    ->searchable(),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('service_type')
                    ->badge()
                    ->formatStateUsing(fn (ServiceType|string|null $state): ?string => $state instanceof ServiceType
                        ? $state->label()
                        : ($state === null ? null : (ServiceType::labels()[$state] ?? $state)))
                    ->color(fn (ServiceType|string|null $state): string => $state instanceof ServiceType
                        ? $state->color()
                        : (ServiceType::colors()[$state] ?? 'gray')),
                TextColumn::make('base_price')
                    ->money()
                    ->sortable(),
                IconColumn::make('is_bookable')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('service_type')
                    ->options(ServiceType::labels()),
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
