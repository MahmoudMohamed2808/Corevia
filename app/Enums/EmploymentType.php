<?php

namespace App\Enums;

enum EmploymentType: string
{
    case FullTime = 'FULL_TIME';
    case PartTime = 'PART_TIME';
    case Contractor = 'CONTRACTOR';
    case Temporary = 'TEMPORARY';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::FullTime->value => 'دوام كامل',
            self::PartTime->value => 'دوام جزئي',
            self::Contractor->value => 'متعاقد',
            self::Temporary->value => 'مؤقت',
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
            self::FullTime->value => 'primary',
            self::PartTime->value => 'info',
            self::Contractor->value => 'warning',
            self::Temporary->value => 'gray',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
