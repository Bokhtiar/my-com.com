<?php

namespace App\Services\Admin;

use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Exceptions\ServiceException;
use App\Models\Plan;
use App\Models\Product;
use App\Models\Store;
use App\Models\StoreInvitation;
use App\Tenancy\CurrentStore;

/**
 * What the store's plan allows. During the free trial everything is allowed.
 */
class PlanLimitService
{
    public function __construct(private CurrentStore $store) {}

    /** The plan whose limits apply now; null = no limits (trial, or no plan bought yet) */
    public function plan(?Store $store = null): ?Plan
    {
        $store ??= $this->store->get();

        return $store->status === StoreStatus::Trial ? null : $store->plan;
    }

    public function ensureCanAddProduct(): void
    {
        $max = $this->plan()?->max_products;

        if ($max !== null && Product::count() >= $max) {
            throw new ServiceException("Your {$this->plan()->name} plan allows {$max} products. Upgrade your plan in Billing to add more.");
        }
    }

    public function ensureCanAddStaff(): void
    {
        $max = $this->plan()?->max_staff;
        if ($max === null) {
            return;
        }

        if ($this->teamCount() >= $max) {
            throw new ServiceException($max === 0
                ? "Your {$this->plan()->name} plan does not include team members. Upgrade your plan in Billing."
                : "Your {$this->plan()->name} plan allows {$max} team ".str('member')->plural($max).'. Upgrade your plan in Billing to invite more.');
        }
    }

    /** @return array{products: array{used: int, max: ?int}, staff: array{used: int, max: ?int}} */
    public function usage(): array
    {
        $plan = $this->plan();

        return [
            'products' => ['used' => Product::count(), 'max' => $plan?->max_products],
            'staff' => ['used' => $this->teamCount(), 'max' => $plan?->max_staff],
        ];
    }

    /** Team members other than owners, plus invitations not answered yet */
    private function teamCount(): int
    {
        return $this->store->get()->users()->wherePivot('role', '!=', StoreRole::Owner->value)->count() + StoreInvitation::count();
    }

    public function allowsCustomDomain(?Store $store = null): bool
    {
        $plan = $this->plan($store);

        return $plan === null || $plan->custom_domain;
    }
}
