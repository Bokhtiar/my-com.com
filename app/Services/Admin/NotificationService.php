<?php

namespace App\Services\Admin;

use App\Models\Admin;

class NotificationService
{
    public function markAllRead(Admin $admin): void
    {
        $admin->unreadNotifications->markAsRead();
    }

    /** Marks one notification read and returns where it should lead */
    public function open(Admin $admin, string $id): string
    {
        $notification = $admin->notifications()->findOrFail($id);
        $notification->markAsRead();

        $data = $notification->data;

        return match (true) {
            isset($data['order_id']) => route('admin.orders.show', $data['order_id']),
            isset($data['product_id']) => route('admin.stock.show', $data['product_id']),
            default => route('admin.dashboard'),
        };
    }
}
