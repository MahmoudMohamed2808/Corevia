<?php

namespace App\Integrations;

use App\Contracts\EtaClient;

class FakeEtaClient implements EtaClient
{
    /** @var list<array{method: string, arguments: array<string, mixed>}> */
    public array $calls = [];

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function submit(array $payload): array
    {
        $this->calls[] = ['method' => 'submit', 'arguments' => ['payload' => $payload]];

        $sequence = 0;

        foreach ($this->calls as $call) {
            if ($call['method'] === 'submit') {
                $sequence++;
            }
        }

        return [
            'success' => true,
            'submission_uuid' => 'eta-fake-'.str_pad((string) $sequence, 8, '0', STR_PAD_LEFT),
            'status' => 'Accepted',
        ];
    }

    public function status(string $uuid): string
    {
        $this->calls[] = ['method' => 'status', 'arguments' => ['uuid' => $uuid]];

        return 'Accepted';
    }
}
