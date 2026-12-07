<?php

namespace App\Enums;

enum StockLogType: string
{
    case Add = 'add';
    case Remove = 'remove';
    case Order = 'order';
    case OrderCancel = 'order_cancel';

    public function label(): string
    {
        return match ($this) {
            self::Add => 'Stock added',
            self::Remove => 'Stock removed',
            self::Order => 'Order',
            self::OrderCancel => 'Order cancelled',
        };
    }
}
