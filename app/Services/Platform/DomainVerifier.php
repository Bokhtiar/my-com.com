<?php

namespace App\Services\Platform;

use App\Models\Store;

/**
 * Checks DNS for an own domain. The owner proves it is theirs with a TXT record:
 *   _lavirax.rahimshop.com  TXT  "lavirax-verify=<token>"
 * and points the domain to us (CNAME to their subdomain, or an A record to the server IP).
 */
class DomainVerifier
{
    public function recordName(Store $store): string
    {
        return '_'.str(config('lavirax.name'))->lower().'.'.$store->custom_domain;
    }

    public function recordValue(Store $store): string
    {
        return str(config('lavirax.name'))->lower().'-verify='.$store->domain_token;
    }

    public function verify(Store $store): bool
    {
        if (! $store->custom_domain || ! $store->domain_token) {
            return false;
        }

        return in_array($this->recordValue($store), $this->txtRecords($this->recordName($store)), true);
    }

    /** @return list<string> */
    protected function txtRecords(string $name): array
    {
        $records = @dns_get_record($name, DNS_TXT);

        return collect($records ?: [])->map(fn ($r) => trim($r['txt'] ?? implode('', $r['entries'] ?? []), '"'))->all();
    }
}
