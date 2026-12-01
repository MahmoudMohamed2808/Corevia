<?php

namespace App\Integrations;

use App\Contracts\EtaClient;
use App\Exceptions\Integration\EtaRejectedException;
use App\Exceptions\Integration\IntegrationException;
use App\Exceptions\Integration\ProviderUnavailableException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class HttpEtaClient implements EtaClient
{
    private ?string $accessToken = null;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $environment = 'preproduction',
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function submit(array $payload): array
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->post('/api/v1/documentsubmissions', $payload),
        );

        $data = $this->decode($response);

        if ($response->failed() || ($data['success'] ?? true) === false) {
            throw new EtaRejectedException(
                'ETA rejected the invoice submission.',
                'eta',
                $this->errorCode($data) ?? (string) $response->status(),
                ['environment' => $this->environment] + $data,
            );
        }

        return $data;
    }

    public function status(string $uuid): string
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->get('/api/v1/documents/status/'.rawurlencode($uuid)),
        );

        $data = $this->decode($response);

        if ($response->failed()) {
            throw new IntegrationException(
                'ETA status lookup failed.',
                'eta',
                (string) $response->status(),
                ['uuid' => $uuid, 'environment' => $this->environment] + $data,
            );
        }

        $status = $data['documentStatus'] ?? $data['status'] ?? null;

        return is_scalar($status) ? (string) $status : 'UNKNOWN';
    }

    private function call(Closure $request): Response
    {
        $http = $this->authenticated();

        try {
            return $request($http);
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'ETA provider is unreachable.',
                'eta',
                'ETA_UNAVAILABLE',
                ['environment' => $this->environment],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'ETA request could not be completed.',
                'eta',
                'ETA_REQUEST_FAILED',
                ['environment' => $this->environment],
                $exception,
            );
        }
    }

    private function authenticated(): PendingRequest
    {
        $http = Http::fieldops('eta')
            ->baseUrl($this->baseUrl)
            ->acceptJson();

        $token = $this->accessToken();

        return $token === '' ? $http : $http->withToken($token);
    }

    private function accessToken(): string
    {
        if ($this->accessToken !== null) {
            return $this->accessToken;
        }

        if ($this->clientId === '' || $this->clientSecret === '') {
            return $this->accessToken = '';
        }

        try {
            $response = Http::fieldops('eta')
                ->baseUrl($this->baseUrl)
                ->asForm()
                ->post('/api/v1/connect/token', [
                    'grant_type' => 'client_credentials',
                    'client_id' => $this->clientId,
                    'client_secret' => $this->clientSecret,
                ]);
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'ETA authentication is unreachable.',
                'eta',
                'ETA_UNAVAILABLE',
                [],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'ETA authentication could not be completed.',
                'eta',
                'ETA_AUTH_FAILED',
                [],
                $exception,
            );
        }

        if ($response->failed()) {
            throw new ProviderUnavailableException(
                'ETA authentication failed.',
                'eta',
                (string) $response->status(),
                $this->decodeSafe($response),
            );
        }

        $token = $response->json('access_token');

        if (! is_string($token) || $token === '') {
            throw new ProviderUnavailableException(
                'ETA returned an invalid access token.',
                'eta',
                'ETA_AUTH_INVALID',
                $this->decodeSafe($response),
            );
        }

        return $this->accessToken = $token;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $data = $response->json();

        if (! is_array($data)) {
            throw new IntegrationException(
                'ETA returned a non-JSON response.',
                'eta',
                'ETA_INVALID_RESPONSE',
                ['status' => $response->status(), 'body' => $response->body()],
            );
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeSafe(Response $response): array
    {
        $data = $response->json();

        return is_array($data) ? $data : ['status' => $response->status(), 'body' => $response->body()];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function errorCode(array $data): ?string
    {
        $error = is_array($data['error'] ?? null) ? $data['error'] : [];
        $code = $error['code'] ?? $data['code'] ?? null;

        return is_scalar($code) ? (string) $code : null;
    }
}
