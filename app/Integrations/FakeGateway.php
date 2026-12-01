<?php

namespace App\Integrations;

use App\Contracts\PaymentGateway;

class FakeGateway implements PaymentGateway
{
    /** @var list<array{method: string, arguments: array<string, mixed>}> */
    public array $calls = [];

    /**
     * @param  array<string, mixed>  $meta
     * @return array{transaction_id: string, status: string, provider: string, raw: array<string, mixed>}
     */
    public function charge(float $amount, string $currency, array $meta = []): array
    {
        $this->calls[] = [
            'method' => 'charge',
            'arguments' => ['amount' => $amount, 'currency' => $currency, 'meta' => $meta],
        ];

        $sequence = 0;

        foreach ($this->calls as $call) {
            if ($call['method'] === 'charge') {
                $sequence++;
            }
        }

        return [
            'transaction_id' => 'fake-'.str_pad((string) $sequence, 8, '0', STR_PAD_LEFT),
            'status' => 'success',
            'provider' => 'fake',
            'raw' => ['amount' => $amount, 'currency' => $currency],
        ];
    }

    public function refund(string $transactionId): bool
    {
        $this->calls[] = ['method' => 'refund', 'arguments' => ['transactionId' => $transactionId]];

        return true;
    }
}
