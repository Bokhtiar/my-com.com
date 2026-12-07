<?php

namespace App\Services\Admin;

use App\Exceptions\ServiceException;
use App\Services\Platform\DomainCheckService;
use App\Services\Platform\DomainVerifier;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Str;

/**
 * The store's own domain (rahimshop.com): add it, show the DNS records, check them, remove it.
 * Checked again every few minutes by lavirax:check-domains until it works.
 */
class DomainService
{
    public function __construct(
        private CurrentStore $store,
        private PlanLimitService $limits,
        private DomainVerifier $verifier,
        private DomainCheckService $checker,
    ) {}

    /** What the settings page shows for the domain */
    public function details(): array
    {
        $store = $this->store->get();

        return [
            'allowed' => $this->limits->allowsCustomDomain($store),
            'recordName' => $store->custom_domain ? $this->verifier->recordName($store) : null,
            'recordValue' => $store->custom_domain ? $this->verifier->recordValue($store) : null,
            'target' => $store->subdomainHost(),
            'serverIp' => config('lavirax.server_ip'),
        ];
    }

    public function connect(string $domain): void
    {
        $store = $this->store->get();

        if (! $this->limits->allowsCustomDomain($store)) {
            throw new ServiceException("Your {$store->plan?->name} plan does not include an own domain. Upgrade in Billing.");
        }
        if ($store->custom_domain === $domain) {
            return;
        }

        $store->update([
            'custom_domain' => $domain,
            'domain_token' => Str::lower(Str::random(32)),
            'domain_verified_at' => null,
            'domain_checked_at' => null,
        ]);
    }

    /** Looks at DNS now. True when the domain is connected */
    public function check(): bool
    {
        $store = $this->store->get();
        if (! $store->custom_domain) {
            throw new ServiceException('Add a domain first.');
        }

        return $this->checker->check($store);
    }

    public function remove(): void
    {
        $this->store->get()->update(['custom_domain' => null, 'domain_token' => null, 'domain_verified_at' => null, 'domain_checked_at' => null]);
    }
}
