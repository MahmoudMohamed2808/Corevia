<?php

namespace App\Enums;

enum WorkOrderType: string
{
    case Repair = 'REPAIR';
    case Maintenance = 'MAINTENANCE';
    case Installation = 'INSTALLATION';
    case Inspection = 'INSPECTION';
    case Warranty = 'WARRANTY';
    case Contract = 'CONTRACT';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Repair->value => 'إصلاح',
            self::Maintenance->value => 'صيانة',
            self::Installation->value => 'تركيب',
            self::Inspection->value => 'فحص',
            self::Warranty->value => 'ضمان',
            self::Contract->value => 'تعاقد',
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
            self::Warranty->value => 'info',
            self::Contract->value => 'gray',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
