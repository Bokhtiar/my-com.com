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

        return $next($request);
    }
}
