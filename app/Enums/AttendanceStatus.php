<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Pending = 'PENDING';
    case Present = 'PRESENT';
    case Late = 'LATE';
    case Absent = 'ABSENT';
    case Incomplete = 'INCOMPLETE';
    case RestDay = 'REST_DAY';
    case Excused = 'EXCUSED';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Pending->value => 'قيد الانتظار',
            self::Present->value => 'حاضر',
            self::Late->value => 'متأخر',
            self::Absent->value => 'غائب',
            self::Incomplete->value => 'غير مكتمل',
            self::RestDay->value => 'يوم راحة',
            self::Excused->value => 'معذور',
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
            self::Pending->value => 'warning',
            self::Present->value => 'success',
            self::Late->value => 'warning',
            self::Absent->value => 'danger',
            self::Incomplete->value => 'info',
            self::RestDay->value => 'gray',
            self::Excused->value => 'info',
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
            self::Pending->value => [self::Present->value, self::Late->value, self::Absent->value, self::Incomplete->value, self::RestDay->value, self::Excused->value],
            self::Incomplete->value => [self::Present->value, self::Late->value, self::Absent->value, self::Excused->value],
            self::Present->value => [self::Incomplete->value, self::Excused->value],
            self::Late->value => [self::Incomplete->value, self::Excused->value],
            self::Absent->value => [self::Incomplete->value, self::Excused->value],
            self::RestDay->value => [],
            self::Excused->value => [],
        ];
    }

    public function isFinal(): bool
    {
        return self::allowedTransitions()[$this->value] === [];
    }
}
