<?php

namespace App\Enums;

enum MovementType: string
{
    case Receipt = 'RECEIPT';
    case Issue = 'ISSUE';
    case TransferOut = 'TRANSFER_OUT';
    case TransferIn = 'TRANSFER_IN';
    case Adjustment = 'ADJUSTMENT';
    case ReturnIn = 'RETURN_IN';
    case ReturnOut = 'RETURN_OUT';
    case WorkOrderConsumption = 'WORK_ORDER_CONSUMPTION';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::Receipt->value => 'استلام',
            self::Issue->value => 'صرف',
            self::TransferOut->value => 'تحويل صادر',
            self::TransferIn->value => 'تحويل وارد',
            self::Adjustment->value => 'تسوية',
            self::ReturnIn->value => 'مرتجع وارد',
            self::ReturnOut->value => 'مرتجع صادر',
            self::WorkOrderConsumption->value => 'استهلاك أمر عمل',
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
            self::Receipt->value => 'success',
            self::Issue->value => 'warning',
            self::TransferOut->value => 'info',
            self::TransferIn->value => 'info',
            self::Adjustment->value => 'primary',
            self::ReturnIn->value => 'success',
            self::ReturnOut->value => 'danger',
            self::WorkOrderConsumption->value => 'primary',
        ];
    }

    public function color(): string
    {
        return self::colors()[$this->value] ?? 'gray';
    }
}
