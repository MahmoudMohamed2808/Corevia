<?php

namespace App\Enums;

enum AssetStatus: string
{
    case Active = 'ACTIVE';
    case UnderRepair = 'UNDER_REPAIR';
    case Retired = 'RETIRED';
    case Scrapped = 'SCRAPPED';
    case Lost = 'LOST';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Active->value => 'نشط',
            self::UnderRepair->value => 'تحت الإصلاح',
            self::Retired->value => 'خارج الخدمة',
            self::Scrapped->value => 'مُخرد',
            self::Lost->value => 'مفقود',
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
            self::Active->value => 'success',
            self::UnderRepair->value => 'warning',
            self::Retired->value => 'gray',
            self::Scrapped->value => 'danger',
            self::Lost->value => 'danger',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
