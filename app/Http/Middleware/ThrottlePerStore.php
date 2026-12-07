<?php

namespace App\Http\Middleware;

use App\Tenancy\CurrentStore;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * "throttle:10,1" with a fair key. Laravel's own key is only domain + IP, so every store
 * (and every throttled route) would share one counter per IP — and many customers in
 * Bangladesh share a mobile operator's IP. Here each store and each route counts alone.
 */
class ThrottlePerStore extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        $store = app(CurrentStore::class)->id() ?? 'platform';
        $route = $request->route()?->getName() ?? $request->path();
        $who = $request->user()?->getAuthIdentifier() ?? $request->ip();

        return sha1($store.'|'.$route.'|'.$who);
    }
}
