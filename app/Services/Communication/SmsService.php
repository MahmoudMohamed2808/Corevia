<?php

namespace App\Services\Communication;

use App\Contracts\SmsGateway;
use App\Exceptions\Domain\ValidationFailedException;
use App\Exceptions\Integration\ProviderUnavailableException;

class SmsService
{
    public function __construct(protected ?SmsGateway $gateway = null) {}

    public function send(string $to, string $message): void
    {
        $gateway = $this->requireGateway();

        if (trim($to) === '') {
            throw new ValidationFailedException('An SMS recipient is required.');
        }

        if (trim($message) === '') {
            throw new ValidationFailedException('An SMS message body is required.');
        }

        $gateway->send($to, $message);
    }

    public function balance(): float
    {
        return $this->requireGateway()->balance();
    }

    private function requireGateway(): SmsGateway
    {
        return $this->gateway ?? throw new ProviderUnavailableException('No SMS gateway is configured.', 'sms');
    }
}
