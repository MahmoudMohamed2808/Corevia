<?php

namespace App\Enums;

enum ScopeType: string
{
    case Tenant = 'TENANT';
    case Branch = 'BRANCH';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Tenant->value => 'الشركة',
            self::Branch->value => 'الفرع',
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
            self::Tenant->value => 'primary',
            self::Branch->value => 'info',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
