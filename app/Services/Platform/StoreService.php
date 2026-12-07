<?php

namespace App\Services\Platform;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Collection;

class StoreService
{
    /** Stores the user works in, newest first, with their role */
    public function forUser(User $user): Collection
    {
        return $user->stores()->latest('stores.created_at')->get();
    }

    /** The store a user may open, or 404 */
    public function findForUser(User $user, int $storeId): Store
    {
        return $user->stores()->whereKey($storeId)->firstOrFail();
    }

    /** The sample shop linked from the landing page (first store), if any */
    public function demo(): ?Store
    {
        return Store::firstWhere('subdomain', 'myecom');
    }
}
