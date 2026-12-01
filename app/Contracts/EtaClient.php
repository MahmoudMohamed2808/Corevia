<?php

namespace App\Contracts;

use App\Exceptions\Integration\IntegrationException;

interface EtaClient
{
    /**
     * Submit invoice documents to the Egyptian Tax Authority.
     *
     * @param  array<string, mixed>  $payload  Submission envelope, e.g. `['documents' => list<array<string, mixed>>]`
     * @return array<string, mixed> Response envelope, e.g. `['success' => bool, 'submission_uuid' => string]`
     *
     * @throws IntegrationException
     */
    public function submit(array $payload): array;

    /**
     * Resolve the current ETA status of a submitted document.
     *
     * @throws IntegrationException
     */
    public function status(string $uuid): string;
}
