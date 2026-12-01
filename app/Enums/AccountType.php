<?php

namespace App\Enums;

enum AccountType: string
{
    case Asset = 'ASSET';
    case Liability = 'LIABILITY';
    case Equity = 'EQUITY';
    case Revenue = 'REVENUE';
    case Expense = 'EXPENSE';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Asset->value => 'أصول',
            self::Liability->value => 'التزامات',
            self::Equity->value => 'حقوق الملكية',
            self::Revenue->value => 'إيرادات',
            self::Expense->value => 'مصروفات',
        ];
    }

    public function label(): string
    {
        return self::labels()[$this->value] ?? $this->value;
    }

    /** @return array<string, string> */
    public static function colors(): array
    {
        return [
            self::Asset->value => 'primary',
            self::Liability->value => 'warning',
            self::Equity->value => 'info',
            self::Revenue->value => 'success',
            self::Expense->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
