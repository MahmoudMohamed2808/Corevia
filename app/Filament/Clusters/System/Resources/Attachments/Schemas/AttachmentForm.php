<?php

namespace App\Filament\Clusters\System\Resources\Attachments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class AttachmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('attachable_type')
                    ->required(),
                TextInput::make('attachable_public_id')
                    ->required(),
                Select::make('document_category_id')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TextInput::make('original_name')
                    ->required(),
                TextInput::make('mime_type'),
                TextInput::make('size_bytes')
                    ->numeric(),
                TextInput::make('visibility')
                    ->required()
                    ->default('PRIVATE'),
                DatePicker::make('expires_at'),
                TextInput::make('notes'),
            ]);
    }
}
