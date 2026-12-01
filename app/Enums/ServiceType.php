<?php

namespace App\Enums;

enum ServiceType: string
{
    case Repair = 'REPAIR';
    case Maintenance = 'MAINTENANCE';
    case Installation = 'INSTALLATION';
    case Inspection = 'INSPECTION';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Repair->value => 'إصلاح',
            self::Maintenance->value => 'صيانة',
            self::Installation->value => 'تركيب',
            self::Inspection->value => 'فحص',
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
            self::Repair->value => 'warning',
            self::Maintenance->value => 'primary',
            self::Installation->value => 'info',
            self::Inspection->value => 'success',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
