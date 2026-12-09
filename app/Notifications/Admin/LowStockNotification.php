<?php

namespace App\Notifications\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Notifications\Notification;

class LowStockNotification extends Notification
{
    public function __construct(public Product $product, public ?ProductVariant $variant = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'low_stock',
            'title' => 'Low stock: '.$this->product->name.($this->variant ? ' ('.$this->variant->label().')' : ''),
            'message' => ($this->variant ?? $this->product)->stock.' left (limit '.$this->product->low_stock_threshold.')',
            'product_id' => $this->product->id,
            'store_id' => $this->product->store_id,
        ];
    }
}
