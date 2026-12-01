<?php

namespace App\Providers;

use App\Contracts\Clock;
use App\Contracts\EtaClient;
use App\Contracts\PaymentGateway;
use App\Contracts\SmsGateway;
use App\Contracts\StorageDriver;
use App\Contracts\WhatsAppClient;
use App\Integrations\EgyptSmsGateway;
use App\Integrations\FakeEtaClient;
use App\Integrations\FakeGateway;
use App\Integrations\FakeWhatsAppClient;
use App\Integrations\FawryGateway;
use App\Integrations\HttpEtaClient;
use App\Integrations\LocalPrivateDriver;
use App\Integrations\LogSmsGateway;
use App\Integrations\MetaWhatsAppClient;
use App\Integrations\PaymobGateway;
use App\Integrations\S3Driver;
use App\Integrations\SystemClock;
use App\Integrations\TwilioSmsGateway;
use App\Services\Support\ClockService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class IntegrationServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->registerEta();
        $this->registerWhatsApp();
        $this->registerSms();
        $this->registerPayments();
        $this->registerStorage();
        $this->registerClock();

        Http::macro('fieldops', function (string $integration = 'eta'): PendingRequest {
            $timeout = max(1, (int) config("integrations.{$integration}.timeout", 15));
            $retry = max(0, (int) config("integrations.{$integration}.retry", 3));

            return Http::withOptions([
                'timeout' => $timeout,
                'connect_timeout' => $timeout,
            ])->retry($retry, 100);
        });
    }

    public function boot(): void
    {
        RateLimiter::for('eta', fn (Request $request): Limit => Limit::perMinute(60)
            ->by($this->rateKey($request, 'eta')));

        RateLimiter::for('whatsapp', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($this->rateKey($request, 'whatsapp')));

        RateLimiter::for('api-clients', fn (Request $request): Limit => Limit::perMinute(300)
            ->by($this->rateKey($request, 'api-clients')));
    }

    private function registerEta(): void
    {
        $this->app->bind(HttpEtaClient::class, fn (): HttpEtaClient => new HttpEtaClient(
            baseUrl: (string) config('integrations.eta.base_url', ''),
            clientId: (string) config('integrations.eta.client_id', ''),
            clientSecret: (string) config('integrations.eta.client_secret', ''),
            environment: (string) config('integrations.eta.environment', 'preproduction'),
        ));

        $this->app->bind(FakeEtaClient::class, fn (): FakeEtaClient => new FakeEtaClient);

        $this->app->bind(EtaClient::class, function (): EtaClient {
            return match (config('integrations.eta.driver')) {
                'http' => $this->app->make(HttpEtaClient::class),
                default => $this->app->make(FakeEtaClient::class),
            };
        });
    }

    private function registerWhatsApp(): void
    {
        $this->app->bind(MetaWhatsAppClient::class, fn (): MetaWhatsAppClient => new MetaWhatsAppClient(
            accessToken: (string) config('integrations.whatsapp.access_token', ''),
            phoneNumberId: (string) config('integrations.whatsapp.phone_number_id', ''),
            apiVersion: (string) config('integrations.whatsapp.api_version', 'v21.0'),
            verifyToken: (string) config('integrations.whatsapp.verify_token', ''),
        ));

        $this->app->bind(FakeWhatsAppClient::class, fn (): FakeWhatsAppClient => new FakeWhatsAppClient);

        $this->app->bind(WhatsAppClient::class, function (): WhatsAppClient {
            return match (config('integrations.whatsapp.driver')) {
                'meta' => $this->app->make(MetaWhatsAppClient::class),
                default => $this->app->make(FakeWhatsAppClient::class),
            };
        });
    }

    private function registerSms(): void
    {
        $this->app->bind(TwilioSmsGateway::class, fn (): TwilioSmsGateway => new TwilioSmsGateway(
            accountSid: (string) config('integrations.sms.username', ''),
            authToken: (string) config('integrations.sms.password', ''),
            sender: (string) config('integrations.sms.sender', ''),
        ));

        $this->app->bind(EgyptSmsGateway::class, fn (): EgyptSmsGateway => new EgyptSmsGateway(
            baseUrl: (string) config('integrations.sms.base_url', 'https://api.smsmisr.com/api'),
            username: (string) config('integrations.sms.username', ''),
            password: (string) config('integrations.sms.password', ''),
            sender: (string) config('integrations.sms.sender', ''),
        ));

        $this->app->bind(LogSmsGateway::class, fn (): LogSmsGateway => new LogSmsGateway(
            sender: (string) config('integrations.sms.sender', ''),
        ));

        $this->app->bind(SmsGateway::class, function (): SmsGateway {
            return match (config('integrations.sms.driver')) {
                'twilio' => $this->app->make(TwilioSmsGateway::class),
                'egypt' => $this->app->make(EgyptSmsGateway::class),
                default => $this->app->make(LogSmsGateway::class),
            };
        });
    }

    private function registerPayments(): void
    {
        $this->app->bind(PaymobGateway::class, fn (): PaymobGateway => new PaymobGateway(
            apiKey: (string) config('integrations.payments.paymob.api_key', ''),
            secretKey: (string) config('integrations.payments.paymob.secret_key', ''),
        ));

        $this->app->bind(FawryGateway::class, fn (): FawryGateway => new FawryGateway(
            merchantCode: (string) config('integrations.payments.fawry.merchant_code', ''),
            secretKey: (string) config('integrations.payments.fawry.secret_key', ''),
        ));

        $this->app->bind(FakeGateway::class, fn (): FakeGateway => new FakeGateway);

        $this->app->bind(PaymentGateway::class, function (): PaymentGateway {
            return match (config('integrations.payments.driver')) {
                'paymob' => $this->app->make(PaymobGateway::class),
                'fawry' => $this->app->make(FawryGateway::class),
                default => $this->app->make(FakeGateway::class),
            };
        });
    }

    private function registerStorage(): void
    {
        $this->app->bind(LocalPrivateDriver::class, fn (): LocalPrivateDriver => new LocalPrivateDriver(
            disk: (string) config('filesystems.default', 'local'),
        ));

        $this->app->bind(S3Driver::class, fn (): S3Driver => new S3Driver(disk: 's3'));

        $this->app->bind(StorageDriver::class, function (): StorageDriver {
            return match (config('filesystems.default')) {
                's3' => $this->app->make(S3Driver::class),
                default => $this->app->make(LocalPrivateDriver::class),
            };
        });
    }

    private function registerClock(): void
    {
        $this->app->singleton(SystemClock::class, fn (): SystemClock => new SystemClock(
            $this->app->make(ClockService::class),
        ));

        $this->app->bind(Clock::class, fn (): Clock => $this->app->make(SystemClock::class));
    }

    private function rateKey(Request $request, string $limiter): string
    {
        $identifier = $request->user()?->getAuthIdentifier();

        return $limiter.':'.($identifier !== null ? (string) $identifier : (string) $request->ip());
    }
}
