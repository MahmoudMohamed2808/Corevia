<?php

namespace App\Filament\Clusters\Finance\Resources\JournalEntries\Pages;

use App\Filament\Clusters\Finance\Resources\JournalEntries\JournalEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateJournalEntry extends CreateRecord
{
    protected static string $resource = JournalEntryResource::class;
}
