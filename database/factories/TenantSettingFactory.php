<?php

namespace Database\Factories;

use App\Models\Currency;
use App\Models\TenantSetting;
use App\Models\Timezone;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TenantSetting>
 */
class TenantSettingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'default_currency_id' => Currency::factory(),
            'timezone' => fn (): string => Timezone::factory()->create()->name,
            'locale' => 'ar',
            'date_format' => 'Y-m-d',
            'booking_mode' => 'APPROVAL',
            'financial_year_start_month' => 1,
            'allow_multi_currency' => false,
            'settings' => [
                'invoice_footer' => 'شكراً لتعاونكم',
                'default_notification_channel' => 'email',
            ],
        ];
    }

    /**
     * Indicate that bookings do not need an approval step.
     */
    public function directBooking(): static
    {
        return $this->state(fn (array $attributes): array => [
            'booking_mode' => 'DIRECT',
        ]);
    }

    /**
     * Indicate that both booking modes are available.
     */
    public function bothBookingModes(): static
    {
        return $this->state(fn (array $attributes): array => [
            'booking_mode' => 'BOTH',
        ]);
    }
}
