<?php

namespace App\Filament\Clusters\Customers\Resources\Customers\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InteractionsRelationManager extends RelationManager
{
    protected static string $relationship = 'interactions';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('direction')
                    ->options([
                        'INBOUND' => 'Inbound',
                        'OUTBOUND' => 'Outbound',
                    ])
                    ->default(null),
                TextInput::make('subject')
                    ->default(null),
                Textarea::make('body')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('occurred_at')
                    ->required(),
                TextInput::make('related_type')
                    ->default(null),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('subject')
            ->columns([
                TextColumn::make('occurred_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('direction')
                    ->badge()
                    ->searchable(),
                TextColumn::make('subject')
                    ->searchable(),
                TextColumn::make('body')
                    ->searchable()
                    ->limit(80),
            ])
            ->filters([
                SelectFilter::make('direction')
                    ->options([
                        'INBOUND' => 'Inbound',
                        'OUTBOUND' => 'Outbound',
                    ]),
            ])
            ->defaultSort('occurred_at', 'desc')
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
