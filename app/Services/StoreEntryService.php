<?php

namespace App\Services;

use App\Models\Store;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * One-click jump from the main site into a store's admin panel.
 * Each store has its own domain (and so its own login cookie), so the main site makes
 * a one-time link that works for 2 minutes and logs the user in on the store's domain.
 */
class StoreEntryService
{
    private const MINUTES = 2;

    /**
     * @param  ?string  $viewer  super admin name when Lavirax support opens the store as its owner
     */
    public function link(User $user, Store $store, string $then = 'admin', ?string $viewer = null): string
    {
        $token = Str::random(48);
        Cache::put($this->key($token), [
            'user' => $user->id, 'store' => $store->id, 'then' => $then, 'viewer' => $viewer,
        ], now()->addMinutes(self::MINUTES));

        return $store->url('admin/enter/'.$token);
    }

    /**
     * Logs in with a link token (once). Returns the path to go to, or null when the link is not valid here.
     */
    public function enter(string $token, Store $store): ?string
    {
        $data = Cache::pull($this->key($token));

        if (! $data || $data['store'] !== $store->id) {
            return null;
        }

        $user = User::find($data['user']);
        if (! $user || ! $user->belongsToStore($store)) {
            return null;
        }

        Auth::guard('admin')->login($user);
        session()->regenerate();
        // Shown as a banner in the admin panel so support never forgets whose shop this is
        session(['support_viewer' => $data['viewer'] ?? null]);

        return '/'.ltrim($data['then'], '/');
    }

    private function key(string $token): string
    {
        return 'store-entry:'.hash('sha256', $token);
    }
}
