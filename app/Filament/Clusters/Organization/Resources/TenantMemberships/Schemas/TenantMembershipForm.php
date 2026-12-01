<?php

namespace App\Filament\Clusters\Organization\Resources\TenantMemberships\Schemas;

use App\Enums\MembershipStatus;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class TenantMembershipForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->relationship('user', 'name')
                    ->required(),
                TextInput::make('membership_number')
                    ->default(null),
                Select::make('status')
                    ->options(MembershipStatus::labels())
                    ->required(),
                DateTimePicker::make('joined_at'),
                TextInput::make('invited_by_user_id')
                    ->numeric()
                    ->default(null),
            ]);
    }
}
