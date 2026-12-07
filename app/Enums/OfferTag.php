<?php

namespace App\Enums;

enum OfferTag: string
{
    case FlashSale = 'flash_sale';
    case NewArrival = 'new_arrival';
    case BestSeller = 'best_seller';
    case Featured = 'featured';

    public function label(): string
    {
        return match ($this) {
            self::FlashSale => 'Flash Sale',
            self::NewArrival => 'New Arrival',
            self::BestSeller => 'Best Seller',
            self::Featured => 'Featured',
        };
    }
}
