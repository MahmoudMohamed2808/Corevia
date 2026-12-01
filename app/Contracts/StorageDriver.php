<?php

namespace App\Contracts;

use App\Exceptions\Integration\IntegrationException;

interface StorageDriver
{
    /**
     * Store the contents and return the stored path.
     *
     * @throws IntegrationException
     */
    public function put(string $path, string $contents): string;

    /**
     * @throws IntegrationException
     */
    public function get(string $path): ?string;

    /**
     * @throws IntegrationException
     */
    public function delete(string $path): bool;

    /**
     * @throws IntegrationException
     */
    public function signedUrl(string $path, int $minutes = 5): string;
}
