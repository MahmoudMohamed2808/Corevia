<?php

namespace App\Integrations;

use App\Contracts\WhatsAppClient;
use App\Exceptions\Integration\IntegrationException;
use App\Exceptions\Integration\ProviderUnavailableException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class MetaWhatsAppClient implements WhatsAppClient
{
    public function __construct(
        private readonly string $accessToken,
        private readonly string $phoneNumberId,
        private readonly string $apiVersion = 'v21.0',
        private readonly string $verifyToken = '',
    ) {}

    /**
     * @param  array<string, mixed>  $params
     */
    public function sendTemplate(string $to, string $template, array $params = []): void
    {
        $language = $params['language'] ?? 'en';

        $payload = [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'template',
            'template' => [
                'name' => $template,
                'language' => ['code' => is_scalar($language) ? (string) $language : 'en'],
            ],
        ];

        $components = $params['components'] ?? null;

        if (is_array($components)) {
            $payload['template']['components'] = $components;
        }

        $this->sendMessage($payload);
    }

    public function sendDocument(string $to, string $url): void
    {
        $this->sendMessage([
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'document',
            'document' => ['link' => $url],
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function verifyWebhook(array $payload): bool
    {
        $hub = is_array($payload['hub'] ?? null) ? $payload['hub'] : [];
        $mode = $hub['mode'] ?? $payload['hub.mode'] ?? null;
        $token = $hub['verify_token'] ?? $payload['hub.verify_token'] ?? null;
        $challenge = $hub['challenge'] ?? $payload['hub.challenge'] ?? null;

        if ($mode !== 'subscribe' || ! is_string($challenge)) {
            return false;
        }

        if ($this->verifyToken !== '' && ! hash_equals($this->verifyToken, is_scalar($token) ? (string) $token : '')) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $message
     */
    private function sendMessage(array $message): void
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->post($this->endpoint(), $message),
        );

        if ($response->failed()) {
            $data = $response->json();
            $error = is_array($data['error'] ?? null) ? $data['error'] : [];

            throw new IntegrationException(
                'WhatsApp request failed.',
                'whatsapp',
                (string) ($error['code'] ?? $response->status()),
                is_array($data) ? $data : ['body' => $response->body()],
            );
        }
    }

    private function call(Closure $request): Response
    {
        $http = Http::fieldops('whatsapp')
            ->withToken($this->accessToken)
            ->acceptJson();

        try {
            return $request($http);
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'WhatsApp provider is unreachable.',
                'whatsapp',
                'WHATSAPP_UNAVAILABLE',
                [],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'WhatsApp request could not be completed.',
                'whatsapp',
                'WHATSAPP_REQUEST_FAILED',
                [],
                $exception,
            );
        }
    }

    private function endpoint(): string
    {
        return sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            trim($this->apiVersion, '/'),
            trim($this->phoneNumberId, '/'),
        );
    }
}
