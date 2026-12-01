<?php

namespace App\Filament\Clusters\Operations\Resources\WorkOrders\RelationManagers;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class DiagnosticsRelationManager extends RelationManager
{
    protected static string $relationship = 'diagnoses';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Textarea::make('symptom')
                    ->required()
                    ->columnSpanFull(),
                Textarea::make('root_cause')
                    ->default(null)
                    ->columnSpanFull(),
                Select::make('severity')
                    ->options([
                        'MINOR' => 'Minor',
                        'MAJOR' => 'Major',
                        'CRITICAL' => 'Critical',
                    ])
                    ->default('MINOR')
                    ->required(),
                Select::make('visit_id')
                    ->relationship('visit', 'visit_number')
                    ->searchable()
                    ->default(null),
                Select::make('asset_id')
                    ->relationship('asset', 'name')
                    ->searchable()
                    ->default(null),
                Toggle::make('is_confirmed')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('symptom')
            ->columns([
                TextColumn::make('symptom')
                    ->searchable()
                    ->limit(60),
                TextColumn::make('severity')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'CRITICAL' => 'danger',
                        'MAJOR' => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('root_cause')
                    ->limit(60),
                TextColumn::make('asset.name')
                    ->searchable(),
                IconColumn::make('is_confirmed')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('severity')
                    ->options([
                        'MINOR' => 'Minor',
                        'MAJOR' => 'Major',
                        'CRITICAL' => 'Critical',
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
