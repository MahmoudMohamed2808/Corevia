<?php

namespace App\Exceptions\Integration;

use RuntimeException;

class IntegrationException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(
        string $message,
        public readonly string $provider,
        public readonly ?string $code = null,
        public readonly array $payload = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
