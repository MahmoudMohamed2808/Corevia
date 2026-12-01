<?php

namespace App\Services\Communication;

use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\DB;
use Throwable;

class WebhookDispatcher
{
    private const STATUS_PENDING = 'PENDING';

    private const STATUS_SENT = 'SENT';

    private const STATUS_FAILED = 'FAILED';

    private const MAX_ATTEMPTS = 5;

    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected ?HttpFactory $http = null,
    ) {}

    /**
     * Fan an event out to every active webhook subscribed to it.
     *
     * @param  object|array{event: string, payload?: array<string, mixed>}  $event
     * @return Collection<int, WebhookDelivery>
     */
    public function dispatch(object|array $event): Collection
    {
        $tenantId = $this->requireTenantId();
        $eventName = $this->eventName($event);
        $payload = $this->eventPayload($event);

        $webhooks = Webhook::query()
            ->where('is_active', true)
            ->get()
            ->filter(static fn (Webhook $webhook): bool => in_array($eventName, $webhook->events ?? [], true));

        $deliveries = new Collection;

        foreach ($webhooks as $webhook) {
            $delivery = DB::transaction(fn (): WebhookDelivery => $this->createDelivery($webhook, $eventName, $payload));
            $deliveries->push($delivery);
        }

        // Webhook rows exist before any outbound request; failures are recorded
        // on the delivery instead of rolling back the subscription record.
        foreach ($deliveries as $delivery) {
            $this->deliver($delivery);
        }

        return $deliveries;
    }

    /**
     * Retry a failed webhook delivery with exponential backoff.
     */
    public function retry(WebhookDelivery $delivery): WebhookDelivery
    {
        $this->requireTenantId();

        if ($delivery->tenant_id !== $this->tenants->tenantId()) {
            throw new TenantMismatchException('Webhook delivery belongs to another company.');
        }

        if ($delivery->status !== self::STATUS_FAILED) {
            throw new ValidationFailedException('Only a failed webhook delivery can be retried.');
        }

        $attempts = $delivery->attempts + 1;

        if ($attempts > self::MAX_ATTEMPTS) {
            throw new ValidationFailedException('Webhook delivery has exhausted its retry budget.');
        }

        DB::transaction(function () use ($delivery, $attempts): void {
            WebhookDelivery::withoutTimestamps(function () use ($delivery, $attempts): void {
                $delivery->update([
                    'status' => self::STATUS_PENDING,
                    'attempts' => $attempts,
                    'next_retry_at' => $this->clock->now()->addMinutes(2 ** $attempts),
                    'response_status' => null,
                    'response_body' => null,
                ]);
            });
        });

        $this->deliver($delivery);

        return $delivery->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createDelivery(Webhook $webhook, string $eventName, array $payload): WebhookDelivery
    {
        return WebhookDelivery::withoutTimestamps(fn (): WebhookDelivery => WebhookDelivery::query()->create([
            'webhook_id' => $webhook->id,
            'event_type' => $eventName,
            'payload' => $payload,
            'status' => self::STATUS_PENDING,
            'attempts' => 0,
            'created_at' => $this->clock->now(),
        ]));
    }

    private function deliver(WebhookDelivery $delivery): void
    {
        $http = $this->http;
        $webhook = Webhook::query()->find($delivery->webhook_id);

        if ($http === null || $webhook === null) {
            $this->markDelivery($delivery, self::STATUS_FAILED, null, null, 'Webhook transport is unavailable.');

            return;
        }

        $payload = $delivery->payload ?? [];
        $signature = hash_hmac('sha256', (string) json_encode($payload), (string) $webhook->secret);

        try {
            $response = $http->withHeaders([
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'X-FieldOps-Event' => $delivery->event_type,
                'X-FieldOps-Signature' => $signature,
            ])->post($webhook->url, $payload);

            $successful = $response->successful();

            $this->markDelivery(
                $delivery,
                $successful ? self::STATUS_SENT : self::STATUS_FAILED,
                $response->status(),
                mb_substr($response->body(), 0, 2000),
                $successful ? null : 'Webhook endpoint returned an unsuccessful status.',
            );

            $this->markWebhook($webhook, $successful);
        } catch (Throwable $exception) {
            $this->markDelivery($delivery, self::STATUS_FAILED, null, null, $exception->getMessage());
            $this->markWebhook($webhook, false);
        }
    }

    private function markDelivery(
        WebhookDelivery $delivery,
        string $status,
        ?int $responseStatus,
        ?string $responseBody,
        ?string $error,
    ): void {
        DB::transaction(function () use ($delivery, $status, $responseStatus, $responseBody, $error): void {
            WebhookDelivery::withoutTimestamps(function () use ($delivery, $status, $responseStatus, $responseBody, $error): void {
                $delivery->update([
                    'status' => $status,
                    'response_status' => $responseStatus,
                    'response_body' => $status === self::STATUS_FAILED && $error !== null
                        ? mb_substr($error, 0, 2000)
                        : $responseBody,
                    'delivered_at' => $status === self::STATUS_SENT ? $this->clock->now() : null,
                    'next_retry_at' => null,
                ]);
            });
        });
    }

    private function markWebhook(Webhook $webhook, bool $successful): void
    {
        DB::transaction(function () use ($webhook, $successful): void {
            $webhook->update([
                'last_triggered_at' => $this->clock->now(),
                'failure_count' => $successful ? 0 : $webhook->failure_count + 1,
            ]);
        });
    }

    /**
     * @param  object|array{event: string, payload?: array<string, mixed>}  $event
     */
    private function eventName(object|array $event): string
    {
        if (is_array($event)) {
            $name = $event['event'] ?? null;

            if (! is_string($name) || trim($name) === '') {
                throw new ValidationFailedException('A webhook event name is required.');
            }

            return $name;
        }

        return class_basename($event);
    }

    /**
     * @param  object|array{event: string, payload?: array<string, mixed>}  $event
     * @return array<string, mixed>
     */
    private function eventPayload(object|array $event): array
    {
        if (is_array($event)) {
            return $event['payload'] ?? [];
        }

        if (method_exists($event, 'toArray')) {
            /** @var array<string, mixed> $payload */
            $payload = $event->toArray();

            return $payload;
        }

        return get_object_vars($event);
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenants->tenantId();

        if ($tenantId === null) {
            throw new TenantMismatchException('An active company is required to dispatch webhooks.');
        }

        return $tenantId;
    }
}
