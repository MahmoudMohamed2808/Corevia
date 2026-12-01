<?php

namespace App\Enums;

enum Priority: string
{
    case Low = 'LOW';
    case Normal = 'NORMAL';
    case High = 'HIGH';
    case Urgent = 'URGENT';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Low->value => 'منخفضة',
            self::Normal->value => 'عادية',
            self::High->value => 'عالية',
            self::Urgent->value => 'عاجلة',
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
            self::Low->value => 'gray',
            self::Normal->value => 'info',
            self::High->value => 'warning',
            self::Urgent->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
