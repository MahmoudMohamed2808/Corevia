<?php

namespace App\Enums;

enum CustomerKind: string
{
    case Individual = 'INDIVIDUAL';
    case Company = 'COMPANY';
    case Entity = 'ENTITY';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Individual->value => 'فرد',
            self::Company->value => 'شركة',
            self::Entity->value => 'منشأة',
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
            self::Individual->value => 'info',
            self::Company->value => 'primary',
            self::Entity->value => 'warning',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
