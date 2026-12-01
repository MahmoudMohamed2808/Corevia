<?php

namespace App\Events;

use App\Models\CustomerAgreement;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CustomerAgreementActivated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly CustomerAgreement $agreement) {}
}
