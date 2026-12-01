<?php

namespace App\Contracts;

use App\Exceptions\Integration\IntegrationException;

interface WhatsAppClient
{
    /**
     * @param  array<string, mixed>  $params  Optional `language`, `components` and template variables
     *
     * @throws IntegrationException
     */
    public function sendTemplate(string $to, string $template, array $params = []): void;

    /**
     * @throws IntegrationException
     */
    public function sendDocument(string $to, string $url): void;

    /**
     * @param  array<string, mixed>  $payload  Incoming webhook payload
     *
     * @throws IntegrationException
     */
    public function verifyWebhook(array $payload): bool;
}
