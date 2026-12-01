<?php

namespace App\Services\Communication;

use App\Contracts\WhatsAppClient;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Exceptions\Integration\ProviderUnavailableException;
use App\Jobs\SendWhatsAppMessage;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;

class WhatsAppService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected ?WhatsAppClient $client = null,
    ) {}

    /**
     * Queue a WhatsApp template message. The worker talks to the client so a
     * provider outage never blocks the request that triggered the message.
     *
     * @param  array<string, mixed>  $params
     */
    public function sendTemplate(string $to, string $template, array $params = []): void
    {
        $tenantId = $this->requireTenantId();
        $this->assertConfigured();
        $this->assertAddress($to);

        if (trim($template) === '') {
            throw new ValidationFailedException('A WhatsApp template name is required.');
        }

        dispatch(new SendWhatsAppMessage($tenantId, $to, 'template', $template, $params));
    }

    /**
     * Queue a WhatsApp document message.
     */
    public function sendDocument(string $to, string $url): void
    {
        $tenantId = $this->requireTenantId();
        $this->assertConfigured();
        $this->assertAddress($to);

        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            throw new ValidationFailedException('A valid document URL is required.');
        }

        dispatch(new SendWhatsAppMessage($tenantId, $to, 'document', $url));
    }

    /**
     * Verify an inbound webhook (Meta challenge / signature handshake).
     *
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhook(array $payload): bool
    {
        $client = $this->client;

        if ($client === null) {
            throw new ProviderUnavailableException('No WhatsApp client is configured.', 'whatsapp');
        }

        return $client->verifyWebhook($payload);
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenants->tenantId();

        if ($tenantId === null) {
            throw new TenantMismatchException('An active company is required to send WhatsApp messages.');
        }

        return $tenantId;
    }

    private function assertConfigured(): void
    {
        if ($this->client === null) {
            throw new ProviderUnavailableException('No WhatsApp client is configured.', 'whatsapp');
        }
    }

    private function assertAddress(string $to): void
    {
        if (trim($to) === '') {
            throw new ValidationFailedException('A WhatsApp recipient is required.');
        }
    }
}
