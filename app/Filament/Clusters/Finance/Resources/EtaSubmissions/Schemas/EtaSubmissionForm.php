<?php

namespace App\Filament\Clusters\Finance\Resources\EtaSubmissions\Schemas;

use App\Enums\DocumentType;
use App\Enums\EtaStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EtaSubmissionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_invoice_id')
                    ->relationship('invoice', 'document_number')
                    ->searchable()
                    ->required(),
                Select::make('document_type')
                    ->options(DocumentType::class)
                    ->required(),
                TextInput::make('attempt_number')
                    ->numeric()
                    ->default(1)
                    ->required(),
                Textarea::make('request_payload')
                    ->formatStateUsing(fn ($state): string => self::formatPayload($state))
                    ->columnSpanFull(),
                Textarea::make('response_payload')
                    ->formatStateUsing(fn ($state): string => self::formatPayload($state))
                    ->columnSpanFull(),
                TextInput::make('http_status')
                    ->numeric()
                    ->default(null),
                Select::make('status')
                    ->options(EtaStatus::class)
                    ->required(),
                TextInput::make('eta_reference')
                    ->default(null),
                TextInput::make('error_code')
                    ->default(null),
                Textarea::make('error_message')
                    ->default(null)
                    ->columnSpanFull(),
                DateTimePicker::make('submitted_at')
                    ->required(),
            ]);
    }

    protected static function formatPayload(mixed $state): string
    {
        if (is_array($state)) {
            return (string) json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        }

        return (string) $state;
    }
}
