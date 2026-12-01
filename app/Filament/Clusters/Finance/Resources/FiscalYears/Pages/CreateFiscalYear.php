<?php

namespace App\Filament\Clusters\Finance\Resources\FiscalYears\Pages;

use App\Filament\Clusters\Finance\Resources\FiscalYears\FiscalYearResource;
use Filament\Resources\Pages\CreateRecord;

class CreateFiscalYear extends CreateRecord
{
    protected static string $resource = FiscalYearResource::class;
}
