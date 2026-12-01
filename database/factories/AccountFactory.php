<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Models\Account;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => 'ACC-'.fake()->unique()->numerify('####'),
            'name' => fake()->randomElement(['النقدية', 'البنك', 'العملاء', 'الموردون', 'المبيعات', 'المصروفات']),
            'account_type' => AccountType::Asset,
            'normal_balance' => 'DEBIT',
            'is_control' => false,
            'is_postable' => true,
            'currency_id' => null,
            'is_active' => true,
            'description' => fake()->optional()->sentence(),
        ];
    }

    /**
     * Create a control account used for consolidated posting.
     */
    public function control(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_control' => true,
            'is_postable' => false,
        ]);
    }

    /**
     * Put the account under a parent account.
     */
    public function childOf(): static
    {
        return $this->state(fn (array $attributes): array => [
            'parent_id' => Account::factory(),
        ]);
    }

    /**
     * Indicate that the account can no longer be posted to.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
