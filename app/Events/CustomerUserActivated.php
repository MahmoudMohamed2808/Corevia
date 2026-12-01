<?php

namespace App\Events;

use App\Models\CustomerUser;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

final class CustomerUserActivated
{
    use Dispatchable, SerializesModels;

    public function __construct(public readonly CustomerUser $customerUser) {}
}
