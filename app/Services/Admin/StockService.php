<?php

namespace App\Services\Admin;

use App\Enums\StockLogType;
use App\Exceptions\ServiceException;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\Admin\LowStockNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The only place where product stock changes. Every change writes a stock_logs row.
 */
class StockService
{
    /**
     * @param  int  $change  signed: +10 adds, -2 removes
     */
    public function adjust(
        Product $product,
        int $change,
        StockLogType $type,
        ?string $note = null,
        ?User $admin = null,
        ?Order $order = null,
    ): Product {
        if ($change === 0) {
            return $product;
        }

        return DB::transaction(function () use ($product, $change, $type, $note, $admin, $order) {
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            $before = $locked->stock;
            $after = $before + $change;

            if ($after < 0) {
                throw new ServiceException("Not enough stock for {$locked->name} (only {$before} left).");
            }
            if ($after > 1000000) {
                throw new ServiceException('Stock cannot be more than 1,000,000.');
            }

            $locked->update(['stock' => $after]);

            $locked->stockLogs()->create([
                'user_id' => $admin?->id,
                'order_id' => $order?->id,
                'type' => $type,
                'quantity' => $change,
                'stock_after' => $after,
                'note' => $note,
            ]);

            // Tell admins once, when stock first drops to/below the limit
            if ($before > $locked->low_stock_threshold && $after <= $locked->low_stock_threshold) {
                DB::afterCommit(fn () => Notification::send($locked->store->users, new LowStockNotification($locked)));
            }

            $product->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }

    /**
     * @param  array{q?: string, category?: int|string, level?: string}  $filters  level: low | out
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category:id,name', 'mainImage'])
            ->when(trim($filters['q'] ?? ''), fn ($q, $term) => $q->where('name', 'like', "%{$term}%"))
            ->when($filters['category'] ?? null, fn ($q, $id) => $q->where('category_id', $id))
            ->when(($filters['level'] ?? null) === 'low', fn ($q) => $q->lowStock()->where('stock', '>', 0))
            ->when(($filters['level'] ?? null) === 'out', fn ($q) => $q->where('stock', 0))
            ->orderByRaw('stock <= low_stock_threshold desc')
            ->orderBy('stock')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();
    }

    /** @return array{all: int, low: int, out: int} */
    public function levelCounts(): array
    {
        return [
            'all' => Product::count(),
            'low' => Product::lowStock()->where('stock', '>', 0)->count(),
            'out' => Product::where('stock', 0)->count(),
        ];
    }

    public function history(Product $product): LengthAwarePaginator
    {
        return $product->stockLogs()->with(['user:id,name', 'order:id,order_number'])->paginate(25);
    }

    /** Manual change from the stock page: "add" or "remove" a quantity */
    public function manualAdjust(Product $product, string $direction, int $quantity, ?string $note, User $admin): Product
    {
        $add = $direction === 'add';

        return $this->adjust($product, $add ? $quantity : -$quantity, $add ? StockLogType::Add : StockLogType::Remove, $note, $admin);
    }

    public function setThreshold(Product $product, int $threshold): void
    {
        $product->update(['low_stock_threshold' => $threshold]);
    }
}
