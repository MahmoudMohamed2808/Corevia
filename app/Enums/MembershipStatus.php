<?php

namespace App\Enums;

enum MembershipStatus: string
{
    case Invited = 'INVITED';
    case Active = 'ACTIVE';
    case Suspended = 'SUSPENDED';
    case Left = 'LEFT';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Invited->value => 'مدعو',
            self::Active->value => 'نشط',
            self::Suspended->value => 'موقوف',
            self::Left->value => 'منسحب',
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
            self::Invited->value => 'info',
            self::Active->value => 'success',
            self::Suspended->value => 'warning',
            self::Left->value => 'gray',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }

    /** @return array<string, array<int, string>> */
    public static function allowedTransitions(): array
    {
        return [
            self::Invited->value => [self::Active->value, self::Left->value],
            self::Active->value => [self::Suspended->value, self::Left->value],
            self::Suspended->value => [self::Active->value, self::Left->value],
            self::Left->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
