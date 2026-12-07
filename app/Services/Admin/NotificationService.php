<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Tenancy\CurrentStore;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Collection;

/**
 * Bell notifications. A user may work in several stores, so only the
 * current store's notifications are shown or touched.
 */
class NotificationService
{
    public function __construct(private CurrentStore $store) {}

    public function unread(User $user, int $limit = 8): Collection
    {
        return $this->forStore($user->unreadNotifications())->latest()->take($limit)->get();
    }

    public function markAllRead(User $user): void
    {
        $this->forStore($user->unreadNotifications())->update(['read_at' => now()]);
    }

    /** Marks one notification read and returns where it should lead */
    public function open(User $user, string $id): string
    {
        $notification = $this->forStore($user->notifications())->findOrFail($id);
        $notification->markAsRead();

        $data = $notification->data;

        return match (true) {
            isset($data['order_id']) => route('admin.orders.show', $data['order_id']),
            isset($data['product_id']) => route('admin.stock.show', $data['product_id']),
            ($data['type'] ?? null) === 'billing' => route('admin.billing.index'),
            ($data['type'] ?? null) === 'domain' => route('admin.settings.edit').'#domain',
            default => route('admin.dashboard'),
        };
    }

    private function forStore(MorphMany $query): MorphMany
    {
        return $query->where('data->store_id', $this->store->id());
    }
}
