<?php

namespace App\Services\Admin;

use App\Enums\StockLogType;
use App\Exceptions\ServiceException;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Notifications\Admin\LowStockNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * The only place where product and variant stock changes. Every change writes a stock_logs row.
 */
class StockService
{
    /**
     * The one way stock changes. With a variant, the variant's stock changes and the
     * product's stock becomes the sum of its active variants; without, the product's.
     * A product with variants must be given one.
     *
     * @param  int  $change  signed: +10 adds, -2 removes
     */
    public function adjust(
        Product $product,
        int $change,
        StockLogType $type,
        ?string $note = null,
        ?User $admin = null,
        ?Order $order = null,
        ?ProductVariant $variant = null,
    ): Product {
        if ($change === 0) {
            return $product;
        }

        return DB::transaction(function () use ($product, $change, $type, $note, $admin, $order, $variant) {
            // Product first, then variant: the same lock order everywhere, so no deadlocks
            $locked = Product::whereKey($product->id)->lockForUpdate()->firstOrFail();

            if ($locked->has_variants && ! $variant) {
                throw new ServiceException("Choose an option (size, color…) of {$locked->name}.");
            }

            $row = $variant
                ? ProductVariant::whereKey($variant->id)->where('product_id', $locked->id)->lockForUpdate()->firstOrFail()
                : $locked;
            $name = $variant ? "{$locked->name} ({$row->label()})" : $locked->name;

            $before = $row->stock;
            $after = $before + $change;

            if ($after < 0) {
                throw new ServiceException("Not enough stock for {$name} (only {$before} left).");
            }
            if ($after > 1000000) {
                throw new ServiceException('Stock cannot be more than 1,000,000.');
            }

            $row->update(['stock' => $after]);

            if ($variant) {
                $this->syncFromVariants($locked);
                $variant->setRawAttributes($row->getAttributes(), true);
            }

            $locked->stockLogs()->create([
                'variant_id' => $variant?->id,
                'variant_name' => $variant ? $row->label() : null,
                'user_id' => $admin?->id,
                'order_id' => $order?->id,
                'type' => $type,
                'quantity' => $change,
                'stock_after' => $after,
                'note' => $note,
            ]);

            // Tell admins once, when stock first drops to/below the limit (per variant)
            if ($before > $locked->low_stock_threshold && $after <= $locked->low_stock_threshold) {
                $alertVariant = $variant ? $row : null;
                DB::afterCommit(fn () => Notification::send($locked->store->users, new LowStockNotification($locked, $alertVariant)));
            }

            $product->setRawAttributes($locked->getAttributes(), true);

            return $locked;
        });
    }

    /** products.stock = sum of the active variants (what can be sold) */
    public function syncFromVariants(Product $product): void
    {
        $product->update(['stock' => (int) $product->productVariants()->where('is_active', true)->sum('stock')]);
    }

    /**
     * @param  array{q?: string, category?: int|string, level?: string}  $filters  level: low | out
     */
    public function paginate(array $filters): LengthAwarePaginator
    {
        return Product::query()
            ->with(['category:id,name', 'mainImage', 'productVariants'])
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

    /** Manual change from the stock page: "add" or "remove" a quantity (of one variant, if it has them) */
    public function manualAdjust(Product $product, string $direction, int $quantity, ?string $note, User $admin, ?ProductVariant $variant = null): Product
    {
        $add = $direction === 'add';

        return $this->adjust($product, $add ? $quantity : -$quantity, $add ? StockLogType::Add : StockLogType::Remove, $note, $admin, variant: $variant);
    }

    public function setThreshold(Product $product, int $threshold): void
    {
        $product->update(['low_stock_threshold' => $threshold]);
    }
}
