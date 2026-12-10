<?php

namespace App\Enums;

/**
 * Shop designs. Each template has its own pages in resources/views/templates/{value}/
 * and its own CSS (resources/css/templates/{value}.css). A page a template doesn't have
 * falls back to the Market page in resources/views/customer/, shown inside the template's layout.
 */
enum StoreTemplate: string
{
    case Market = 'market';
    case Fashion = 'fashion';
    case Beauty = 'beauty';
    case Electronics = 'electronics';

    public function label(): string
    {
        return match ($this) {
            self::Market => 'Market',
            self::Fashion => 'Fashion Store',
            self::Beauty => 'Beauty Store',
            self::Electronics => 'Electronics Store',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Market => 'Busy marketplace look: wide search, flash sale, lots of products on one page. Good for any shop.',
            self::Fashion => 'Clean boutique look: big photos, tall product cards, colour swatches. Made for clothing, shoes and bags.',
            self::Electronics => 'Clean premium tech look: shop by category tabs, deal of the day, wishlist and side-by-side compare. Made for gadgets and electronics.',
            self::Beauty => 'Soft, offer-filled look: brand deals, shop by price, product rows per category, add to cart from the card. Made for skincare and cosmetics.',
        };
    }

    /** Vite CSS entry for the template's pages */
    public function css(): string
    {
        return match ($this) {
            self::Market => 'resources/css/app.css',
            default => "resources/css/templates/{$this->value}.css",
        };
    }
}
