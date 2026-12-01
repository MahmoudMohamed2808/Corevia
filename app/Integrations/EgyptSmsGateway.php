<?php

namespace App\Integrations;

use App\Contracts\SmsGateway;
use App\Exceptions\Integration\IntegrationException;
use App\Exceptions\Integration\ProviderUnavailableException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class EgyptSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $baseUrl,
        private readonly string $username,
        private readonly string $password,
        private readonly string $sender,
    ) {}

    public function send(string $to, string $message): void
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->get($this->endpoint('/api/sendsms'), [
                'username' => $this->username,
                'password' => $this->password,
                'sender' => $this->sender,
                'mobile' => $to,
                'message' => $message,
            ]),
        );

        if ($response->failed()) {
            throw new IntegrationException(
                'Egypt SMS provider rejected the message.',
                'sms',
                (string) $response->status(),
                $this->errorPayload($response),
            );
        }
    }

    public function balance(): float
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->get($this->endpoint('/api/balance'), [
                'username' => $this->username,
                'password' => $this->password,
            ]),
        );

        $data = $response->json();
        $balance = is_array($data) ? ($data['balance'] ?? null) : ($response->successful() && is_numeric($response->body()) ? $response->body() : null);

        return is_numeric($balance) ? (float) $balance : 0.0;
    }

    private function call(Closure $request): Response
    {
        $http = Http::fieldops('sms')->acceptJson();

        try {
            return $request($http);
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'Egypt SMS provider is unreachable.',
                'sms',
                'EGYPT_SMS_UNAVAILABLE',
                [],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Egypt SMS request could not be completed.',
                'sms',
                'EGYPT_SMS_REQUEST_FAILED',
                [],
                $exception,
            );
        }
    }

    private function endpoint(string $path): string
    {
        return rtrim($this->baseUrl, '/').$path;
    }

    /**
     * @return array<string, mixed>
     */
    private function errorPayload(Response $response): array
    {
        $data = $response->json();

        return is_array($data) ? $data : ['body' => $response->body()];
    }
}
