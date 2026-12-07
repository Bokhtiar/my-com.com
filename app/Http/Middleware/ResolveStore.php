<?php

namespace App\Http\Middleware;

use App\Enums\StoreStatus;
use App\Services\Admin\StoreSettingsService;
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
    public function __construct(
        private StoreResolver $resolver,
        private CurrentStore $current,
        private StoreSettingsService $settings,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $store = $this->resolver->findByHost($request->getHost());

        if (! $store) {
            return response()->view('errors.store-missing', [], 404);
        }

        $this->current->set($store);
        $this->settings->applyToConfig($store);

        // A suspended shop is closed to customers; the owner can still open the admin panel
        if ($store->status === StoreStatus::Suspended && ! $request->is('admin', 'admin/*')) {
            return response()->view('errors.store-suspended', [], 503);
        }

        // Once the own domain is connected, shop pages on the subdomain move there (good for Google).
        // The admin panel keeps working on both, so a login on either address is not lost.
        if ($store->hasDomain() && $request->isMethodSafe() && ! $request->is('admin', 'admin/*')
            && strcasecmp($request->getHost(), $store->subdomainHost()) === 0) {
            return redirect()->away($store->url($request->getRequestUri()), 301);
        }

        return $next($request);
    }
}
