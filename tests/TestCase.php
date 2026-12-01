<?php

namespace Tests;

use App\Models\Timezone;
use App\Services\Support\ClockService;
use App\Services\Support\TenantManager;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;
use Tests\Support\WithTenantContext;

abstract class TestCase extends BaseTestCase
{
    use WithTenantContext;

    protected function setUp(): void
    {
        parent::setUp();

        app(ClockService::class)->clearTestNow();
        app(TenantManager::class)->forget();

        // tenant_settings.timezone has an FK to timezones(name); keep the
        // test database minimal without seeding countries/currencies (tests
        // create their own with explicit codes).
        foreach (['Africa/Cairo', 'UTC', 'America/New_York', 'Europe/London'] as $timezone) {
            Timezone::query()->firstOrCreate(
                ['name' => $timezone],
                ['label' => $timezone, 'is_active' => true],
            );
        }
    }

    protected function tearDown(): void
    {
        app(ClockService::class)->clearTestNow();
        app(TenantManager::class)->forget();

        parent::tearDown();
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
