<?php

namespace Database\Seeders;

use App\Models\Country;
use App\Models\Currency;
use App\Models\GlobalSkill;
use App\Models\Timezone;
use Illuminate\Database\Seeder;

class ReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['iso2' => 'EG', 'iso3' => 'EGY', 'name' => 'Egypt', 'phone_code' => '+20'],
            ['iso2' => 'SA', 'iso3' => 'SAU', 'name' => 'Saudi Arabia', 'phone_code' => '+966'],
            ['iso2' => 'AE', 'iso3' => 'ARE', 'name' => 'United Arab Emirates', 'phone_code' => '+971'],
            ['iso2' => 'KW', 'iso3' => 'KWT', 'name' => 'Kuwait', 'phone_code' => '+965'],
            ['iso2' => 'MA', 'iso3' => 'MAR', 'name' => 'Morocco', 'phone_code' => '+212'],
        ] as $country) {
            Country::query()->updateOrCreate(['iso2' => $country['iso2']], $country);
        }

        foreach ([
            ['code' => 'EGP', 'name' => 'Egyptian Pound', 'symbol' => 'E£', 'decimal_places' => 2],
            ['code' => 'SAR', 'name' => 'Saudi Riyal', 'symbol' => '﷼', 'decimal_places' => 2],
            ['code' => 'AED', 'name' => 'UAE Dirham', 'symbol' => 'د.إ', 'decimal_places' => 2],
            ['code' => 'USD', 'name' => 'US Dollar', 'symbol' => '$', 'decimal_places' => 2],
        ] as $currency) {
            Currency::query()->updateOrCreate(['code' => $currency['code']], $currency);
        }

        foreach ([
            ['name' => 'Africa/Cairo', 'label' => 'القاهرة (GMT+2)'],
            ['name' => 'Asia/Riyadh', 'label' => 'الرياض (GMT+3)'],
            ['name' => 'Asia/Dubai', 'label' => 'دبي (GMT+4)'],
            ['name' => 'Africa/Casablanca', 'label' => 'الدار البيضاء (GMT+1)'],
            ['name' => 'UTC', 'label' => 'UTC'],
            ['name' => 'America/New_York', 'label' => 'New York (ET)'],
            ['name' => 'Europe/London', 'label' => 'London'],
        ] as $timezone) {
            Timezone::query()->updateOrCreate(['name' => $timezone['name']], $timezone);
        }

        foreach ([
            ['code' => 'HVAC', 'name' => 'تكييف وتبريد', 'category' => 'mechanical', 'requires_certification' => true],
            ['code' => 'ELECTRICAL', 'name' => 'كهرباء', 'category' => 'electrical', 'requires_certification' => true],
            ['code' => 'PLUMBING', 'name' => 'سباكة', 'category' => 'plumbing', 'requires_certification' => false],
            ['code' => 'ELEVATOR', 'name' => 'مصاعد', 'category' => 'mechanical', 'requires_certification' => true],
            ['code' => 'CLEANING', 'name' => 'تنظيف', 'category' => 'general', 'requires_certification' => false],
        ] as $skill) {
            GlobalSkill::query()->updateOrCreate(['code' => $skill['code']], $skill);
        }
    }
}
