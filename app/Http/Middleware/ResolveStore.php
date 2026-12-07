<?php

namespace App\Http\Middleware;

use App\Enums\StoreStatus;
use App\Models\Store;
use App\Tenancy\CurrentStore;
use App\Tenancy\StoreResolver;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every store page (shop and admin) runs inside one store, found from the domain.
 */
class ResolveStore
{
    public function __construct(private StoreResolver $resolver, private CurrentStore $current) {}

    public function handle(Request $request, Closure $next): Response
    {
        $store = $this->resolver->findByHost($request->getHost());

        if (! $store) {
            return response()->view('errors.store-missing', [], 404);
        }

        $this->current->set($store);
        $this->shareShopConfig($store);

        // A suspended shop is closed to customers; the owner can still open the admin panel
        if ($store->status === StoreStatus::Suspended && ! $request->is('admin', 'admin/*')) {
            return response()->view('errors.store-suspended', [], 503);
        }

        return $next($request);
    }

    /** Store info replaces the single-shop values in config('shop.*') used by views and services */
    private function shareShopConfig(Store $store): void
    {
        $map = [
            'shop.contact.phone' => 'phone',
            'shop.contact.email' => 'email',
            'shop.contact.address' => 'address',
            'shop.delivery_charge.inside_dhaka' => 'delivery_inside_dhaka',
            'shop.delivery_charge.outside_dhaka' => 'delivery_outside_dhaka',
            'shop.social.facebook' => 'facebook',
            'shop.social.instagram' => 'instagram',
            'shop.social.youtube' => 'youtube',
        ];

        $values = ['shop.name' => $store->name];
        foreach ($map as $configKey => $settingKey) {
            if (filled($store->setting($settingKey))) {
                $values[$configKey] = $store->setting($settingKey);
            }
        }

        config($values);
    }
}
