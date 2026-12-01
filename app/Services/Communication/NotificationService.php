<?php

namespace App\Services\Communication;

use App\Enums\DeliveryStatus;
use App\Enums\NotificationChannel;
use App\Exceptions\Domain\TenantMismatchException;
use App\Exceptions\Domain\ValidationFailedException;
use App\Exceptions\Integration\IntegrationException;
use App\Exceptions\Integration\ProviderUnavailableException;
use App\Jobs\SendNotification;
use App\Models\NotificationDelivery;
use App\Models\NotificationTemplate;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Mail\Mailer;
use Illuminate\Support\Facades\DB;

class NotificationService
{
    public function __construct(
        protected ClockService $clock,
        protected TenantManager $tenants,
        protected TemplateRenderer $renderer,
        protected WhatsAppService $whatsapp,
        protected SmsService $sms,
        protected ?Mailer $mailer = null,
    ) {}

    /**
     * Persist a queued delivery and hand it to the queue after the caller's
     * transaction commits. Nothing is sent before commit.
     *
     * @param  array{
     *     template: string,
     *     channel: NotificationChannel|string,
     *     recipient_type: string,
     *     recipient_id: int,
     *     recipient_address?: string|null,
     *     variables?: array<string, mixed>,
     *     locale?: string,
     *     body?: string|null,
     *     subject?: string|null,
     *     related_type?: string|null,
     *     related_public_id?: string|null,
     *     scheduled_at?: CarbonImmutable|null
     * }  $payload
     */
    public function queue(array $payload): NotificationDelivery
    {
        $tenantId = $this->requireTenantId();

        $delivery = DB::transaction(fn (): NotificationDelivery => $this->createDelivery($payload, DeliveryStatus::Queued));

        DB::afterCommit(fn () => dispatch(new SendNotification($tenantId, $delivery->id)));

        return $delivery;
    }

    /**
     * Render and hand off a delivery immediately. When `delivery_id` is given
     * the existing queued row is reused (this is how the queue worker calls it).
     *
     * @param  array{
     *     template: string,
     *     channel: NotificationChannel|string,
     *     recipient_type: string,
     *     recipient_id: int,
     *     recipient_address?: string|null,
     *     variables?: array<string, mixed>,
     *     locale?: string,
     *     body?: string|null,
     *     subject?: string|null,
     *     related_type?: string|null,
     *     related_public_id?: string|null,
     *     scheduled_at?: CarbonImmutable|null,
     *     delivery_id?: int|null
     * }  $payload
     */
    public function sendNow(array $payload): NotificationDelivery
    {
        $this->requireTenantId();

        $delivery = isset($payload['delivery_id'])
            ? NotificationDelivery::query()->findOrFail($payload['delivery_id'])
            : DB::transaction(fn (): NotificationDelivery => $this->createDelivery($payload, DeliveryStatus::Queued));

        $this->assertOwnDelivery($delivery);

        try {
            $this->deliver($delivery, $payload);

            DB::transaction(function () use ($delivery): void {
                $delivery->update([
                    'status' => DeliveryStatus::Sent,
                    'error_message' => null,
                    'sent_at' => $this->clock->now(),
                    'attempts' => $delivery->attempts + 1,
                ]);
            });
        } catch (IntegrationException $exception) {
            DB::transaction(function () use ($delivery, $exception): void {
                $delivery->update([
                    'status' => DeliveryStatus::Failed,
                    'error_message' => $exception->getMessage(),
                    'attempts' => $delivery->attempts + 1,
                ]);
            });

            throw $exception;
        }

        return $delivery->refresh();
    }

    /**
     * Re-queue a failed delivery after a provider recovers.
     */
    public function retry(NotificationDelivery $delivery): NotificationDelivery
    {
        $tenantId = $this->requireTenantId();
        $this->assertOwnDelivery($delivery);

        if ($delivery->status !== DeliveryStatus::Failed) {
            throw new ValidationFailedException('Only a failed notification delivery can be retried.');
        }

        DB::transaction(function () use ($delivery): void {
            $delivery->update([
                'status' => DeliveryStatus::Queued,
                'error_message' => null,
                'scheduled_at' => $this->clock->now(),
            ]);
        });

        DB::afterCommit(fn () => dispatch(new SendNotification($tenantId, $delivery->id)));

        return $delivery->refresh();
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createDelivery(array $payload, DeliveryStatus $status): NotificationDelivery
    {
        $channel = $this->resolveChannel($payload['channel']);
        $content = $this->resolveContent($payload, $channel);

        return NotificationDelivery::query()->create([
            'notification_template_id' => $content['template']?->id,
            'channel' => $channel,
            'recipient_type' => $payload['recipient_type'],
            'recipient_id' => $payload['recipient_id'],
            'recipient_address' => $payload['recipient_address'] ?? null,
            'subject' => $content['subject'],
            'body' => $content['body'],
            'related_type' => $payload['related_type'] ?? null,
            'related_public_id' => $payload['related_public_id'] ?? null,
            'status' => $status,
            'scheduled_at' => $payload['scheduled_at'] ?? null,
            'created_at' => $this->clock->now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{subject: string|null, body: string, template: NotificationTemplate|null}
     */
    private function resolveContent(array $payload, NotificationChannel $channel): array
    {
        $variables = $payload['variables'] ?? [];

        /** @var NotificationTemplate|null $template */
        $template = NotificationTemplate::query()
            ->where('code', $payload['template'])
            ->where('channel', $channel->value)
            ->where('locale', $payload['locale'] ?? 'ar')
            ->first();

        if ($template === null) {
            $body = $payload['body'] ?? null;

            if ($body === null || $body === '') {
                throw new ValidationFailedException("No active template or body for notification: {$payload['template']}");
            }

            return [
                'subject' => $payload['subject'] ?? null,
                'body' => $this->renderer->render($body, $variables),
                'template' => null,
            ];
        }

        return [
            'subject' => $template->subject === null ? null : $this->renderer->render($template->subject, $variables),
            'body' => $this->renderer->render($template->body, $variables),
            'template' => $template,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function deliver(NotificationDelivery $delivery, array $payload): void
    {
        $address = $delivery->recipient_address;
        $body = (string) $delivery->body;
        $subject = $delivery->subject;
        $variables = $payload['variables'] ?? [];

        switch ($delivery->channel) {
            case NotificationChannel::Sms:
                if ($address === null || $address === '') {
                    throw new ValidationFailedException('An SMS delivery needs a recipient address.');
                }

                $this->sms->send($address, $body);

                break;
            case NotificationChannel::Whatsapp:
                $this->whatsapp->sendTemplate($address ?? '', (string) $payload['template'], $variables);

                break;
            case NotificationChannel::Email:
                if ($this->mailer === null) {
                    throw new ProviderUnavailableException('No mail provider is configured.', 'mail');
                }

                if ($address === null || $address === '') {
                    throw new ValidationFailedException('An email delivery needs a recipient address.');
                }

                $this->mailer->raw($body, static function ($message) use ($address, $subject): void {
                    $message->to($address)->subject($subject ?? 'Notification');
                });

                break;
            case NotificationChannel::InApp:
            case NotificationChannel::Push:
                // In-app and push messages are the persisted delivery row itself;
                // there is no external provider to call.
                break;
        }
    }

    private function resolveChannel(NotificationChannel|string $channel): NotificationChannel
    {
        if ($channel instanceof NotificationChannel) {
            return $channel;
        }

        return NotificationChannel::tryFrom($channel)
            ?? throw new ValidationFailedException("Unsupported notification channel: {$channel}");
    }

    private function requireTenantId(): int
    {
        $tenantId = $this->tenants->tenantId();

        if ($tenantId === null) {
            throw new TenantMismatchException('An active company is required to queue notifications.');
        }

        return $tenantId;
    }

    private function assertOwnDelivery(NotificationDelivery $delivery): void
    {
        if ($delivery->tenant_id !== $this->tenants->tenantId()) {
            throw new TenantMismatchException('Notification delivery belongs to another company.');
        }
    }
}
