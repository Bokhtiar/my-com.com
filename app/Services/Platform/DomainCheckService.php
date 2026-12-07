<?php

namespace App\Services\Platform;

use App\Models\Store;
use App\Notifications\Admin\StoreNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Connects own domains once their DNS is right. Runs every 10 minutes (lavirax:check-domains)
 * and when the owner presses "Check now".
 */
class DomainCheckService
{
    public function __construct(private DomainVerifier $verifier) {}

    /** @return int domains connected in this run */
    public function checkPending(): int
    {
        $connected = 0;

        Store::whereNotNull('custom_domain')->whereNull('domain_verified_at')->with('owners')
            ->each(function (Store $store) use (&$connected) {
                $connected += (int) $this->check($store);
            });

        return $connected;
    }

    /** True when the domain is connected (now or already) */
    public function check(Store $store): bool
    {
        if ($store->hasDomain()) {
            return true;
        }

        $ok = $this->verifier->verify($store);
        $store->update(['domain_checked_at' => now()] + ($ok ? ['domain_verified_at' => now()] : []));

        if ($ok) {
            Notification::send($store->owners, new StoreNotification($store, 'domain', 'Domain connected',
                "{$store->custom_domain} now opens your shop.", 'admin/settings#domain'));
        }

        return $ok;
    }
}
