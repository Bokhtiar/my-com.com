<?php

namespace App\Notifications\Admin;

use App\Models\Product;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    public function __construct(public Product $product) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'title' => 'Low stock: '.$this->product->name,
            'message' => $this->product->stock.' left (limit '.$this->product->low_stock_threshold.')',
            'product_id' => $this->product->id,
            'store_id' => $this->product->store_id,
        ];
    }
}
