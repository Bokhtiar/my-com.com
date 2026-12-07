<?php

namespace App\Models;

use App\Enums\DeliveryZone;
use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use BelongsToStore;

    protected $fillable = [
        'customer_id',
        'order_number', 'customer_name', 'phone', 'address', 'city', 'delivery_zone', 'note',
        'subtotal', 'delivery_charge', 'total', 'payment_method', 'payment_status',
        'status', 'stock_deducted_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_zone' => DeliveryZone::class,
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'stock_deducted_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function stockLogs(): HasMany
    {
        return $this->hasMany(StockLog::class);
    }

    public function scopeStatus(Builder $query, OrderStatus $status): void
    {
        $query->where('status', $status->value);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
