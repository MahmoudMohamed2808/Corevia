<?php

namespace App\Enums;

enum OwnershipType: string
{
    case Customer = 'CUSTOMER';
    case Leased = 'LEASED';
    case Rented = 'RENTED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Customer->value => 'مملوك للعميل',
            self::Leased->value => 'مؤجر',
            self::Rented->value => 'مستأجر',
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
            self::Customer->value => 'primary',
            self::Leased->value => 'info',
            self::Rented->value => 'warning',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
