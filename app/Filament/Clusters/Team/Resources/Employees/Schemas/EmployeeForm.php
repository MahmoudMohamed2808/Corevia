<?php

namespace App\Filament\Clusters\Team\Resources\Employees\Schemas;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class EmployeeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('tenant_membership_id')
                    ->relationship('membership', 'membership_number')
                    ->default(null),
                TextInput::make('employee_code')
                    ->required(),
                TextInput::make('first_name')
                    ->required(),
                TextInput::make('last_name')
                    ->required(),
                TextInput::make('display_name')
                    ->default(null),
                TextInput::make('job_title')
                    ->default(null),
                Select::make('employment_type')
                    ->options(EmploymentType::labels())
                    ->required(),
                DatePicker::make('hire_date'),
                DatePicker::make('termination_date'),
                Select::make('manager_employee_id')
                    ->relationship('manager', 'display_name')
                    ->default(null),
                Select::make('status')
                    ->options(EmployeeStatus::labels())
                    ->default('ACTIVE')
                    ->required(),
                Textarea::make('notes')
                    ->default(null)
                    ->columnSpanFull(),
            ]);
    }
}
