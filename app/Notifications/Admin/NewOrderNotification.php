<?php

namespace App\Notifications\Admin;

use App\Models\Order;
use Illuminate\Notifications\Notification;

class NewOrderNotification extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'new_order',
            'title' => 'New order '.$this->order->order_number,
            'message' => $this->order->customer_name.' · ৳'.number_format((float) $this->order->total),
            'order_id' => $this->order->id,
            'store_id' => $this->order->store_id,
        ];
    }
}
