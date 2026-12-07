<?php

namespace App\Tenancy;

use App\Models\Store;

/**
 * The store this request belongs to (found from the domain by ResolveStore).
 * Empty on the main platform site and in console commands.
 */
class CurrentStore
{
    private ?Store $store = null;

    public function set(?Store $store): void
    {
        $this->store = $store;
    }

    public function get(): ?Store
    {
        return $this->store;
    }

    public function id(): ?int
    {
        return $this->store?->id;
    }

    public function check(): bool
    {
        return $this->store !== null;
    }

    /** Runs a callback as another store, then puts the old one back (seeders, jobs) */
    public function run(Store $store, callable $callback): mixed
    {
        $previous = $this->store;
        $this->store = $store;

        try {
            return $callback($store);
        } finally {
            $this->store = $previous;
        }
    }
}
