<?php

namespace App\Services\Admin;

use App\Enums\OrderStatus;
use App\Enums\StockLogType;
use App\Exceptions\ServiceException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Customer\OrderSmsService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderService
{
    /**
     * Which status an order may move to from its current one.
     * Cancelled orders can be reopened (stock is taken out again).
     */
    private const TRANSITIONS = [
        'pending' => [OrderStatus::Confirmed, OrderStatus::Cancelled],
        'confirmed' => [OrderStatus::Pending, OrderStatus::Shipped, OrderStatus::Cancelled],
        'shipped' => [OrderStatus::Delivered, OrderStatus::Cancelled],
        'delivered' => [],
        'cancelled' => [OrderStatus::Pending, OrderStatus::Confirmed],
    ];

    public function __construct(private StockService $stock, private OrderSmsService $sms) {}

    /**
     * @param  array{q?: string, status?: string}  $filters
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Order::query()
            ->withCount('items')
            ->when(OrderStatus::tryFrom($filters['status'] ?? ''), fn ($q, OrderStatus $s) => $q->status($s))
            ->when(trim($filters['q'] ?? ''), function ($q, string $term) {
                $q->where(fn ($w) => $w->where('order_number', 'like', "%{$term}%")
                    ->orWhere('customer_name', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%"));
            })
            ->latest()
            ->latest('id')
            ->paginate(20)
            ->withQueryString();
    }

    /** @return array<string, int> status value => count, plus "all" */
    public function statusCounts(): array
    {
        $counts = Order::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return ['all' => (int) $counts->sum()]
            + collect(OrderStatus::cases())->mapWithKeys(fn ($s) => [$s->value => (int) ($counts[$s->value] ?? 0)])->all();
    }

    public function forDetails(Order $order): Order
    {
        return $order->load(['items.product.mainImage', 'stockLogs' => fn ($q) => $q->with('product:id,name', 'user:id,name')->latest('id')]);
    }

    /** @return OrderStatus[] */
    public function allowedStatuses(Order $order): array
    {
        return self::TRANSITIONS[$order->status->value];
    }

    /**
     * Change status and keep stock right:
     *  - to Cancelled: stock goes back
     *  - from Cancelled (reopen): stock is taken out again; fails if not enough
     *  - to Delivered: COD payment counts as collected
     * The customer gets an SMS about the new status.
     */
    public function changeStatus(Order $order, OrderStatus $to, User $admin): Order
    {
        $order = DB::transaction(function () use ($order, $to, $admin) {
            $order = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            $from = $order->status;

            if ($from === $to) {
                return $order;
            }

            if (! in_array($to, self::TRANSITIONS[$from->value], true)) {
                throw new ServiceException("An order cannot go from {$from->label()} to {$to->label()}.");
            }

            if ($to === OrderStatus::Cancelled && $order->stock_deducted_at) {
                $this->moveStock($order, $admin, restore: true);
                $order->stock_deducted_at = null;
            }

            if ($from === OrderStatus::Cancelled && ! $order->stock_deducted_at) {
                $this->moveStock($order, $admin, restore: false);
                $order->stock_deducted_at = now();
            }

            $order->status = $to;
            if ($to === OrderStatus::Delivered && $order->payment_method === 'cod') {
                $order->payment_status = 'paid';
            }
            $order->save();

            return $order;
        });

        if ($order->wasChanged('status')) {
            $this->sms->statusChanged($order);
        }

        return $order;
    }

    /** Put the order's items back into stock (restore) or take them out again */
    private function moveStock(Order $order, User $admin, bool $restore): void
    {
        $items = $order->items()->whereNotNull('product_id')->orderBy('product_id')->orderBy('variant_id')->get();

        foreach ($items as $item) {
            $product = Product::find($item->product_id);
            if (! $product) {
                continue;
            }

            // A variant product: the item's own variant. If it was removed since (or the item
            // has none), cancelling has nowhere to put the stock, and reopening can't sell it.
            $variant = null;
            if ($product->has_variants) {
                $variant = $item->variant_id ? ProductVariant::find($item->variant_id) : null;
                if (! $variant) {
                    if ($restore) {
                        continue;
                    }
                    $name = $item->product_name.($item->variant_name ? " ({$item->variant_name})" : '');
                    throw new ServiceException("{$name} is no longer sold, so this order can't be reopened.");
                }
            }

            $this->stock->adjust(
                $product,
                $restore ? $item->quantity : -$item->quantity,
                $restore ? StockLogType::OrderCancel : StockLogType::Order,
                $restore ? "Order {$order->order_number} cancelled" : "Order {$order->order_number} reopened",
                $admin,
                $order,
                $variant,
            );
        }
    }
}
