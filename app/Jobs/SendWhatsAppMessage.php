<?php

namespace App\Jobs;

use App\Contracts\WhatsAppClient;
use App\Exceptions\Integration\ProviderUnavailableException;
use App\Models\Tenant;
use App\Services\Support\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SendWhatsAppMessage implements ShouldBeUnique, ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 5;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60, 120];

    public int $timeout = 60;

    /**
     * @param  array<string, mixed>  $params
     */
    public function __construct(
        public int $tenantId,
        public string $to,
        public string $kind,
        public string $templateOrUrl,
        public array $params = [],
    ) {}

    public function uniqueId(): string
    {
        return 'whatsapp:'.sha1($this->tenantId.$this->to.$this->kind.$this->templateOrUrl);
    }

    public function handle(?WhatsAppClient $client, TenantManager $tenants): void
    {
        if ($client === null) {
            throw new ProviderUnavailableException('No WhatsApp client is configured.', 'whatsapp');
        }

        $tenant = Tenant::find($this->tenantId);

        if ($tenant === null) {
            return;
        }

        $tenants->runFor($tenant, function () use ($client): void {
            if ($this->kind === 'document') {
                $client->sendDocument($this->to, $this->templateOrUrl);

                return;
            }

            $client->sendTemplate($this->to, $this->templateOrUrl, $this->params);
        });
    }
}
