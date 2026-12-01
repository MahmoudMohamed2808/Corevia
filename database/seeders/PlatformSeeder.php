<?php

namespace Database\Seeders;

use App\Models\Addon;
use App\Models\Feature;
use App\Models\Plan;
use App\Models\PlatformRole;
use Illuminate\Database\Seeder;

class PlatformSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['code' => 'platform.super_admin', 'name' => 'Super Admin', 'description' => 'Full platform access'],
            ['code' => 'platform.support', 'name' => 'Support', 'description' => 'Tenant support and impersonation'],
            ['code' => 'platform.billing', 'name' => 'Billing', 'description' => 'Subscriptions and revenue'],
        ] as $role) {
            PlatformRole::query()->updateOrCreate(['code' => $role['code']], $role);
        }

        $features = [
            ['code' => 'users', 'module' => 'iam', 'name' => 'Number of users', 'value_type' => 'LIMIT', 'unit' => 'users'],
            ['code' => 'branches', 'module' => 'organization', 'name' => 'Number of branches', 'value_type' => 'LIMIT', 'unit' => 'branches'],
            ['code' => 'storage_mb', 'module' => 'files', 'name' => 'Storage', 'value_type' => 'LIMIT', 'unit' => 'storage_mb'],
            ['code' => 'sms', 'module' => 'communication', 'name' => 'SMS messages', 'value_type' => 'METERED', 'unit' => 'sms'],
            ['code' => 'bookings', 'module' => 'booking', 'name' => 'Bookings', 'value_type' => 'BOOLEAN'],
            ['code' => 'work_orders', 'module' => 'work_order', 'name' => 'Work orders', 'value_type' => 'BOOLEAN'],
            ['code' => 'accounting', 'module' => 'accounting', 'name' => 'General ledger', 'value_type' => 'BOOLEAN'],
            ['code' => 'eta', 'module' => 'billing', 'name' => 'ETA e-invoicing', 'value_type' => 'BOOLEAN'],
        ];

        foreach ($features as $feature) {
            Feature::query()->updateOrCreate(['code' => $feature['code']], $feature);
        }

        foreach ([
            ['code' => 'starter', 'name' => 'Starter', 'trial_days' => 14, 'is_public' => true, 'sort_order' => 1],
            ['code' => 'professional', 'name' => 'Professional', 'trial_days' => 14, 'is_public' => true, 'sort_order' => 2],
            ['code' => 'enterprise', 'name' => 'Enterprise', 'trial_days' => 30, 'is_public' => false, 'sort_order' => 3],
        ] as $plan) {
            Plan::query()->updateOrCreate(['code' => $plan['code']], $plan);
        }

        foreach ([
            ['code' => 'extra_users', 'name' => 'Extra users', 'feature_id' => Feature::query()->where('code', 'users')->value('id')],
            ['code' => 'extra_sms', 'name' => 'SMS bundle', 'feature_id' => Feature::query()->where('code', 'sms')->value('id')],
        ] as $addon) {
            if ($addon['feature_id'] !== null) {
                Addon::query()->updateOrCreate(['code' => $addon['code']], $addon);
            }
        }
    }
}
