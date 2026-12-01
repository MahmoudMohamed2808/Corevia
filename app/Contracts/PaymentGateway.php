<?php

namespace App\Contracts;

use App\Exceptions\Integration\IntegrationException;

interface PaymentGateway
{
    /**
     * @param  array<string, mixed>  $meta  Provider-specific metadata (billing data, reference numbers, ...)
     * @return array{transaction_id: string, status: string, provider: string, raw: array<string, mixed>}
     *
     * @throws IntegrationException
     */
    public function charge(float $amount, string $currency, array $meta = []): array;

    /**
     * @throws IntegrationException
     */
    public function refund(string $transactionId): bool;
}
