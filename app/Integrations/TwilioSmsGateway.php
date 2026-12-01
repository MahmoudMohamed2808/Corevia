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

class TwilioSmsGateway implements SmsGateway
{
    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
        private readonly string $sender,
    ) {}

    public function send(string $to, string $message): void
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->post($this->endpoint('/Messages.json'), [
                'To' => $to,
                'From' => $this->sender,
                'Body' => $message,
            ]),
        );

        if ($response->failed()) {
            throw new IntegrationException(
                'Twilio rejected the SMS.',
                'sms',
                (string) $response->status(),
                $this->errorPayload($response),
            );
        }
    }

    public function balance(): float
    {
        $response = $this->call(
            fn (PendingRequest $http): Response => $http->get($this->endpoint('/Balance.json')),
        );

        $data = $response->json();
        $balance = is_array($data) ? ($data['balance'] ?? null) : null;

        return is_numeric($balance) ? (float) $balance : 0.0;
    }

    private function call(Closure $request): Response
    {
        $http = Http::fieldops('sms')
            ->withBasicAuth($this->accountSid, $this->authToken)
            ->acceptJson();

        try {
            return $request($http);
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'Twilio provider is unreachable.',
                'sms',
                'TWILIO_UNAVAILABLE',
                [],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Twilio request could not be completed.',
                'sms',
                'TWILIO_REQUEST_FAILED',
                [],
                $exception,
            );
        }
    }

    private function endpoint(string $path): string
    {
        return 'https://api.twilio.com/2010-04-01/Accounts/'.rawurlencode($this->accountSid).$path;
    }

    /**
     * @return array<string, mixed>
     */
    private function errorPayload(Response $response): array
    {
        $data = $response->json();
        $error = is_array($data['error'] ?? null) ? $data['error'] : [];

        if ($error !== []) {
            return ['error' => $error];
        }

        return is_array($data) ? $data : ['body' => $response->body()];
    }
}
