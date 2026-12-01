<?php

namespace App\Contracts;

use App\Exceptions\Integration\IntegrationException;

interface SmsGateway
{
    /**
     * @throws IntegrationException
     */
    public function send(string $to, string $message): void;

    /**
     * @throws IntegrationException
     */
    public function balance(): float;
}
