<?php

namespace App\Services\SuperAdmin;

use App\Enums\OrderStatus;
use App\Enums\StoreStatus;
use App\Exceptions\ServiceException;
use App\Models\Store;
use App\Services\StoreEntryService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Super admin actions on stores. Every change is written to the audit log.
 */
class StoreService
{
    public function __construct(private AuditService $audit, private StoreEntryService $entry) {}

    /** @param  array{q?: string, status?: string}  $filters */
    public function paginate(array $filters): LengthAwarePaginator
    {
        $term = trim($filters['q'] ?? '');

        return Store::query()
            ->with('owners:id,name,email')
            ->withCount(['products', 'orders', 'users'])
            ->when($term, fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$term}%")
                ->orWhere('subdomain', 'like', "%{$term}%")
                ->orWhere('custom_domain', 'like', "%{$term}%")
                ->orWhereHas('users', fn ($u) => $u->where('email', 'like', "%{$term}%"))))
            ->when(StoreStatus::tryFrom($filters['status'] ?? ''), fn ($q, $status) => $q->where('status', $status))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();
    }

    public function details(Store $store): array
    {
        $sales = $store->orders()->where('status', '!=', OrderStatus::Cancelled->value);

        return [
            'members' => $store->users()->orderBy('name')->get(),
            'productCount' => $store->products()->count(),
            'orderCount' => $store->orders()->count(),
            'sales30' => (float) (clone $sales)->where('created_at', '>=', now()->subDays(30))->sum('total'),
            'lastOrderAt' => $store->orders()->max('created_at'),
            'invoiceCount' => $store->invoices()->count(),
            'logs' => $this->audit->paginate($store->id, 15),
        ];
    }

    public function suspend(Store $store, ?string $reason): void
    {
        if ($store->status === StoreStatus::Suspended) {
            throw new ServiceException('This store is already suspended.');
        }

        $store->update(['status' => StoreStatus::Suspended]);
        $this->audit->log('store.suspended', $store, array_filter(['reason' => $reason]));
    }

    /** Back to business: trial if the trial is still running, otherwise active */
    public function activate(Store $store): void
    {
        $status = $store->trial_ends_at?->isFuture() && ! $store->plan_id ? StoreStatus::Trial : StoreStatus::Active;
        $store->update(['status' => $status]);
        $this->audit->log('store.activated', $store, ['status' => $status->value]);
    }

    /** For local testing or when DNS checks fail but the domain is known to point here */
    public function markDomainConnected(Store $store): void
    {
        if (! $store->custom_domain) {
            throw new ServiceException('This store has not added a domain.');
        }

        $store->update(['domain_verified_at' => now(), 'domain_checked_at' => now()]);
        $this->audit->log('store.domain_connected', $store, ['domain' => $store->custom_domain]);
    }

    /** Adds days to the trial (from today if it already ended) and opens the store again */
    public function extendTrial(Store $store, int $days): void
    {
        $from = $store->trial_ends_at?->isFuture() ? $store->trial_ends_at : now();
        $store->update(['trial_ends_at' => $from->copy()->addDays($days), 'status' => StoreStatus::Trial]);
        $this->audit->log('store.trial_extended', $store, ['days' => $days, 'until' => $store->trial_ends_at->toDateString()]);
    }

    /** One-time link into the store's admin as its owner (for support), logged */
    public function loginAsOwner(Store $store): string
    {
        $owner = $store->owners()->first() ?? throw new ServiceException('This store has no owner.');
        $admin = auth('super')->user();

        $this->audit->log('store.login_as_owner', $store, ['owner' => $owner->email]);

        return $this->entry->link($owner, $store, 'admin', $admin->name);
    }
}
