<?php

namespace App\Http\Controllers\Customer\Concerns;

use App\Support\ShopTemplate;
use Illuminate\View\View;

trait RendersShopPages
{
    /** A shop page from the store's template, e.g. shopView('products.show', [...]) */
    protected function shopView(string $page, array $data = []): View
    {
        return app(ShopTemplate::class)->view($page, $data);
    }
}
