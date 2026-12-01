<?php

namespace App\Integrations;

use App\Contracts\PaymentGateway;
use App\Exceptions\Integration\IntegrationException;
use App\Exceptions\Integration\ProviderUnavailableException;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class PaymobGateway implements PaymentGateway
{
    private const BASE_URL = 'https://accept.paymob.com';

    private ?string $authToken = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $secretKey,
    ) {}

    /**
     * @param  array<string, mixed>  $meta
     * @return array{transaction_id: string, status: string, provider: string, raw: array<string, mixed>}
     */
    public function charge(float $amount, string $currency, array $meta = []): array
    {
        $authToken = $this->authenticate();
        $amountCents = (int) round($amount * 100);

        $orderResponse = $this->call(
            fn (PendingRequest $http): Response => $http->post(self::BASE_URL.'/api/ecommerce/orders', [
                'auth_token' => $authToken,
                'amount_cents' => $amountCents,
                'currency' => $currency,
                'delivery_needed' => false,
                'items' => [],
            ]),
        );
        $order = $this->decode($orderResponse);
        $orderId = $order['id'] ?? null;

        $billingData = is_array($meta['billing_data'] ?? null) ? $meta['billing_data'] : [
            'first_name' => (string) ($meta['first_name'] ?? 'Customer'),
            'last_name' => (string) ($meta['last_name'] ?? 'Customer'),
            'email' => (string) ($meta['email'] ?? 'customer@example.com'),
            'phone_number' => (string) ($meta['phone_number'] ?? ''),
            'country' => (string) ($meta['country'] ?? 'EG'),
            'city' => (string) ($meta['city'] ?? 'Cairo'),
            'street' => (string) ($meta['street'] ?? ''),
            'building' => (string) ($meta['building'] ?? ''),
            'floor' => (string) ($meta['floor'] ?? ''),
            'apartment' => (string) ($meta['apartment'] ?? ''),
        ];

        $keyResponse = $this->call(
            fn (PendingRequest $http): Response => $http->post(self::BASE_URL.'/api/acceptance/payment_keys', [
                'auth_token' => $authToken,
                'amount_cents' => $amountCents,
                'expiration' => 3600,
                'order_id' => $orderId,
                'currency' => $currency,
                'billing_data' => $billingData,
                'integration_id' => (string) ($meta['integration_id'] ?? $this->apiKey),
            ]),
        );
        $paymentKey = $this->decode($keyResponse);
        $token = $paymentKey['token'] ?? null;

        return [
            'transaction_id' => is_scalar($token) && $token !== '' ? (string) $token : (string) $orderId,
            'status' => 'pending',
            'provider' => 'paymob',
            'raw' => ['order' => $order, 'payment_key' => $paymentKey],
        ];
    }

    public function refund(string $transactionId): bool
    {
        $authToken = $this->authenticate();

        $response = $this->call(
            fn (PendingRequest $http): Response => $http
                ->withHeaders(['X-Paymob-Signature' => hash_hmac('sha512', $transactionId, $this->secretKey)])
                ->post(self::BASE_URL.'/api/acceptance/refunds', [
                    'auth_token' => $authToken,
                    'transaction_id' => $transactionId,
                ]),
        );

        $this->decode($response);

        return true;
    }

    private function authenticate(): string
    {
        if ($this->authToken !== null) {
            return $this->authToken;
        }

        $response = $this->call(
            fn (PendingRequest $http): Response => $http->post(self::BASE_URL.'/api/auth/tokens', [
                'api_key' => $this->apiKey,
            ]),
        );

        $data = $this->decode($response);
        $token = $data['token'] ?? null;

        if (! is_string($token) || $token === '') {
            throw new ProviderUnavailableException(
                'Paymob authentication failed.',
                'payments',
                'PAYMOB_AUTH_INVALID',
                $data,
            );
        }

        return $this->authToken = $token;
    }

    private function call(Closure $request): Response
    {
        try {
            $response = $request(Http::fieldops('payments')->acceptJson());
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'Paymob provider is unreachable.',
                'payments',
                'PAYMOB_UNAVAILABLE',
                [],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Paymob request could not be completed.',
                'payments',
                'PAYMOB_REQUEST_FAILED',
                [],
                $exception,
            );
        }

        if ($response->failed()) {
            $data = $response->json();

            throw new IntegrationException(
                'Paymob rejected the request.',
                'payments',
                (string) $response->status(),
                is_array($data) ? $data : ['body' => $response->body()],
            );
        }

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function decode(Response $response): array
    {
        $data = $response->json();

        if (! is_array($data)) {
            throw new IntegrationException(
                'Paymob returned a non-JSON response.',
                'payments',
                'PAYMOB_INVALID_RESPONSE',
                ['status' => $response->status(), 'body' => $response->body()],
            );
        }

        return $data;
    }
}
