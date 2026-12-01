<?php

namespace App\Integrations;

use App\Contracts\SmsGateway;
use Illuminate\Support\Facades\Log;

class LogSmsGateway implements SmsGateway
{
    public function __construct(private readonly string $sender = '') {}

    public function send(string $to, string $message): void
    {
        Log::info('SMS dispatched to log driver.', [
            'provider' => 'log',
            'to' => $to,
            'from' => $this->sender,
            'message' => $message,
        ]);
    }

    public function balance(): float
    {
        return 0.0;
    }
}
