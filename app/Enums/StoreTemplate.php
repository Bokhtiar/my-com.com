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

    public function label(): string
    {
        return match ($this) {
            self::Market => 'Market',
            self::Fashion => 'Fashion Store',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Market => 'Busy marketplace look: wide search, flash sale, lots of products on one page. Good for any shop.',
            self::Fashion => 'Clean boutique look: big photos, tall product cards, colour swatches. Made for clothing, shoes and bags.',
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
