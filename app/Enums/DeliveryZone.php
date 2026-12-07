<?php

namespace App\Enums;

enum DeliveryZone: string
{
    case InsideDhaka = 'inside_dhaka';
    case OutsideDhaka = 'outside_dhaka';

    public function label(): string
    {
        return match ($this) {
            self::InsideDhaka => 'Inside Dhaka',
            self::OutsideDhaka => 'Outside Dhaka',
        };
    }
}
