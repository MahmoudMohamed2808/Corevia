<?php

namespace App\Filament\Clusters\Assets\Resources\Assets\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class WarrantiesRelationManager extends RelationManager
{
    protected static string $relationship = 'warranties';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('warranty_type')
                    ->required()
                    ->default('MANUFACTURER'),
                TextInput::make('provider_name'),
                TextInput::make('policy_number'),
                DatePicker::make('starts_at')
                    ->required(),
                DatePicker::make('ends_at')
                    ->required(),
                TextInput::make('claim_phone')
                    ->tel(),
                Textarea::make('terms')
                    ->columnSpanFull(),
                TextInput::make('status')
                    ->required()
                    ->default('ACTIVE'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('policy_number')
            ->columns([
                TextColumn::make('warranty_type')
                    ->badge(),
                TextColumn::make('provider_name')
                    ->searchable(),
                TextColumn::make('policy_number')
                    ->searchable(),
                TextColumn::make('starts_at')
                    ->date(),
                TextColumn::make('ends_at')
                    ->date(),
                TextColumn::make('status')
                    ->badge(),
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
