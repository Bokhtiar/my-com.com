<?php

namespace App\Tenancy;

use App\Models\Store;
use Illuminate\Support\Str;

/**
 * Finds the store for a host name:
 *   rahim.lavirax.com → subdomain "rahim"
 *   rahimshop.com / www.rahimshop.com → verified custom domain
 * The main platform domain itself has no store.
 */
class StoreResolver
{
    public function findByHost(string $host): ?Store
    {
        $host = Str::lower($host);
        $platform = Str::lower(config('lavirax.domain'));

        if ($host === $platform || $host === 'www.'.$platform) {
            return null;
        }

        if (Str::endsWith($host, '.'.$platform)) {
            $subdomain = Str::beforeLast($host, '.'.$platform);

            return str_contains($subdomain, '.') ? null : Store::firstWhere('subdomain', $subdomain);
        }

        return Store::whereIn('custom_domain', [$host, Str::after($host, 'www.')])
            ->whereNotNull('domain_verified_at')
            ->first();
    }
}
