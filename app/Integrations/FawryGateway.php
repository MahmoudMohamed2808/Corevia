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

class FawryGateway implements PaymentGateway
{
    private const BASE_URL = 'https://www.fawry.io/api/fawry';

    public function __construct(
        private readonly string $merchantCode,
        private readonly string $secretKey,
    ) {}

    /**
     * @param  array<string, mixed>  $meta
     * @return array{transaction_id: string, status: string, provider: string, raw: array<string, mixed>}
     */
    public function charge(float $amount, string $currency, array $meta = []): array
    {
        $reference = (string) ($meta['merchant_ref_num'] ?? 'FO-'.bin2hex(random_bytes(8)));
        $chargeItems = is_array($meta['charge_items'] ?? null) ? $meta['charge_items'] : [
            ['item_id' => 'service', 'description' => 'Service charge', 'price' => $amount, 'quantity' => 1],
        ];
        $mobile = (string) ($meta['customer_mobile'] ?? '');
        $email = (string) ($meta['customer_email'] ?? '');
        $itemsJson = json_encode($chargeItems) ?: '';
        $signature = hash('sha256', $this->merchantCode.$reference.$mobile.$email.number_format($amount, 2, '.', '').$itemsJson.$this->secretKey);

        $response = $this->call(
            fn (PendingRequest $http): Response => $http->post(self::BASE_URL.'/charge', [
                'merchantCode' => $this->merchantCode,
                'merchantRefNum' => $reference,
                'customerMobile' => $mobile,
                'customerEmail' => $email,
                'amount' => $amount,
                'currencyCode' => $currency,
                'chargeItems' => $chargeItems,
                'signature' => $signature,
            ]),
        );

        $data = $this->decode($response);
        $transactionId = $data['payment_reference'] ?? $data['reference_number'] ?? $reference;

        return [
            'transaction_id' => is_scalar($transactionId) ? (string) $transactionId : $reference,
            'status' => ($data['status_code'] ?? null) === 200 ? 'success' : 'pending',
            'provider' => 'fawry',
            'raw' => $data,
        ];
    }

    public function refund(string $transactionId): bool
    {
        $signature = hash('sha256', $this->merchantCode.$transactionId.$this->secretKey);

        $response = $this->call(
            fn (PendingRequest $http): Response => $http->post(self::BASE_URL.'/refund', [
                'merchantCode' => $this->merchantCode,
                'referenceNumber' => $transactionId,
                'signature' => $signature,
            ]),
        );

        $data = $this->decode($response);

        return ($data['status_code'] ?? null) === 200;
    }

    private function call(Closure $request): Response
    {
        try {
            $response = $request(Http::fieldops('payments')->acceptJson());
        } catch (ConnectionException $exception) {
            throw new ProviderUnavailableException(
                'Fawry provider is unreachable.',
                'payments',
                'FAWRY_UNAVAILABLE',
                [],
                $exception,
            );
        } catch (Throwable $exception) {
            throw new IntegrationException(
                'Fawry request could not be completed.',
                'payments',
                'FAWRY_REQUEST_FAILED',
                [],
                $exception,
            );
        }

        if ($response->failed()) {
            $data = $response->json();

            throw new IntegrationException(
                'Fawry rejected the request.',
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
                'Fawry returned a non-JSON response.',
                'payments',
                'FAWRY_INVALID_RESPONSE',
                ['status' => $response->status(), 'body' => $response->body()],
            );
        }

        return $data;
    }
}
