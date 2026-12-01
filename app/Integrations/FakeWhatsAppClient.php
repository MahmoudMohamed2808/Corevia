<?php

namespace App\Integrations;

use App\Contracts\WhatsAppClient;

class FakeWhatsAppClient implements WhatsAppClient
{
    /** @var list<array{method: string, arguments: array<string, mixed>}> */
    public array $calls = [];

    /**
     * @param  array<string, mixed>  $params
     */
    public function sendTemplate(string $to, string $template, array $params = []): void
    {
        $this->calls[] = [
            'method' => 'sendTemplate',
            'arguments' => ['to' => $to, 'template' => $template, 'params' => $params],
        ];
    }

    public function sendDocument(string $to, string $url): void
    {
        $this->calls[] = [
            'method' => 'sendDocument',
            'arguments' => ['to' => $to, 'url' => $url],
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhook(array $payload): bool
    {
        $this->calls[] = ['method' => 'verifyWebhook', 'arguments' => ['payload' => $payload]];

        return true;
    }
}
