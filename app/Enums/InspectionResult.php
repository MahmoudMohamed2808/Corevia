<?php

namespace App\Enums;

enum InspectionResult: string
{
    case Pass = 'PASS';
    case Fail = 'FAIL';
    case NeedsFollowup = 'NEEDS_FOLLOWUP';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Pass->value => 'نجح',
            self::Fail->value => 'فشل',
            self::NeedsFollowup->value => 'يحتاج متابعة',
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
            self::Pass->value => 'success',
            self::Fail->value => 'danger',
            self::NeedsFollowup->value => 'warning',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
