<?php

namespace App\Filament\Clusters\Customers\Resources\Customers\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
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

class AgreementsRelationManager extends RelationManager
{
    protected static string $relationship = 'agreements';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('agreement_number')
                    ->required(),
                TextInput::make('title')
                    ->required(),
                Select::make('branch_id')
                    ->relationship('branch', 'name')
                    ->searchable()
                    ->preload()
                    ->default(null),
                DatePicker::make('starts_on')
                    ->required(),
                DatePicker::make('ends_on'),
                TextInput::make('sla_response_hours')
                    ->numeric()
                    ->default(null),
                TextInput::make('sla_resolution_hours')
                    ->numeric()
                    ->default(null),
                TextInput::make('discount_percent')
                    ->numeric()
                    ->default(null),
                TextInput::make('payment_terms_days')
                    ->numeric()
                    ->default(null),
                Toggle::make('auto_renew')
                    ->required(),
                DateTimePicker::make('signed_at'),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('agreement_number')
                    ->searchable(),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->searchable(),
                TextColumn::make('branch.name')
                    ->searchable(),
                TextColumn::make('starts_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('ends_on')
                    ->date()
                    ->sortable(),
                TextColumn::make('sla_response_hours')
                    ->numeric()
                    ->sortable(),
                IconColumn::make('auto_renew')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'DRAFT' => 'Draft',
                        'ACTIVE' => 'Active',
                        'EXPIRED' => 'Expired',
                        'TERMINATED' => 'Terminated',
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
