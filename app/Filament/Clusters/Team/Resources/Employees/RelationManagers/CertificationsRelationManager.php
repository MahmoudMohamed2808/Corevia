<?php

namespace App\Filament\Clusters\Team\Resources\Employees\RelationManagers;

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
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CertificationsRelationManager extends RelationManager
{
    protected static string $relationship = 'certifications';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('certification_name')
                    ->required(),
                TextInput::make('issuing_authority')
                    ->default(null),
                TextInput::make('certificate_number')
                    ->default(null),
                DatePicker::make('issued_at'),
                DatePicker::make('expires_at'),
                TextInput::make('verification_status')
                    ->default('PENDING')
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('certification_name')
            ->columns([
                TextColumn::make('certification_name')
                    ->searchable(),
                TextColumn::make('issuing_authority')
                    ->searchable(),
                TextColumn::make('certificate_number')
                    ->searchable(),
                TextColumn::make('issued_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('expires_at')
                    ->date()
                    ->sortable(),
                TextColumn::make('verification_status')
                    ->badge()
                    ->searchable(),
            ])
            ->filters([
                SelectFilter::make('verification_status'),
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
