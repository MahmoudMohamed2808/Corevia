<?php

namespace App\Events;

use App\Models\ChecklistTemplate;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class ChecklistTemplateCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly ChecklistTemplate $template) {}
}
