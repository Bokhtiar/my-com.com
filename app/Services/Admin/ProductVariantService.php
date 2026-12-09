<?php

namespace App\Services\Admin;

use App\Enums\StockLogType;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;

/**
 * Options (Size: S, M, L) and their variants (one per combination) from the product form.
 *
 *  - Turning variants on: the product's own stock is taken out (logged), each variant gets its own.
 *  - Editing: a variant keeps its id, price and stock while its combination still exists;
 *    a new combination starts with the stock typed in the form (0 if none).
 *  - A combination that is gone: its stock is taken out (logged), then the row is deleted,
 *    or soft-deleted if an order has it, so the order keeps its link.
 *  - Turning variants off: all variants go the same way; the form's stock becomes the product's.
 * Stock changes go through StockService only.
 */
class ProductVariantService
{
    public const MAX_OPTIONS = 3;

    public const MAX_VARIANTS = 100;

    public function __construct(private StockService $stock) {}

    /**
     * Form input → [['name' => 'Size', 'values' => ['S', 'M']], …]; empty rows dropped,
     * values trimmed and without repeats (case ignored).
     *
     * @param  array<int, array{name?: ?string, values?: ?string}>  $input
     * @return list<array{name: string, values: list<string>}>
     */
    public static function parseOptions(array $input): array
    {
        return collect($input)
            ->map(fn ($row) => [
                'name' => trim((string) ($row['name'] ?? '')),
                'values' => collect(explode(',', (string) ($row['values'] ?? '')))
                    ->map(fn ($v) => trim($v))
                    ->filter(fn ($v) => $v !== '')
                    ->unique(fn ($v) => mb_strtolower($v))
                    ->values()
                    ->all(),
            ])
            ->filter(fn ($o) => $o['name'] !== '' && $o['values'])
            ->values()
            ->all();
    }

    /**
     * Every combination, in option order: [['Size' => 'S', 'Color' => 'Red'], …]
     *
     * @param  list<array{name: string, values: list<string>}>  $options
     * @return list<array<string, string>>
     */
    public static function combinations(array $options): array
    {
        if (! $options) {
            return [];
        }

        $combos = [[]];
        foreach ($options as $option) {
            $next = [];
            foreach ($combos as $combo) {
                foreach ($option['values'] as $value) {
                    $next[] = $combo + [$option['name'] => $value];
                }
            }
            $combos = $next;
        }

        return $combos;
    }

    /** "size:s|color:red"; the form's script builds the same key */
    public static function key(array $combo): string
    {
        return collect($combo)
            ->map(fn ($value, $name) => mb_strtolower($name).':'.mb_strtolower($value))
            ->implode('|');
    }

    /**
     * Saves options and variants of a product that has them on (has_variants is set here).
     *
     * @param  list<array{name: string, values: list<string>}>  $options  from parseOptions()
     * @param  array<int, array<string, mixed>>  $rows  form rows: key, stock, stock_original, price, discount_price, sku, image_id, is_active
     */
    public function save(Product $product, array $options, array $rows, ?User $admin, string $note = 'Edited from product form'): void
    {
        if (! $product->has_variants) {
            // Its own stock can't stay: from now on stock lives on the variants
            $this->stock->adjust($product, -$product->stock, StockLogType::Remove, 'Moved to variants', $admin);
            $product->update(['has_variants' => true]);
        }

        // The owner has now seen and saved each variant's stock
        if ($product->variant_stock_review) {
            $product->update(['variant_stock_review' => false]);
        }

        $this->saveOptions($product, $options);

        $rowsByKey = collect($rows)->keyBy('key');
        $existing = $product->variants()->withTrashed()->get()->keyBy('option_key');
        $keep = [];

        foreach (self::combinations($options) as $position => $combo) {
            $key = self::key($combo);
            $row = $rowsByKey->get($key, []);
            $variant = $existing->get($key) ?? new ProductVariant(['product_id' => $product->id, 'stock' => 0]);
            if ($variant->trashed()) {
                $variant->restore();
            }

            $variant->fill([
                'options' => $combo,
                'option_key' => $key,
                'position' => $position,
                'sku' => filled($row['sku'] ?? null) ? trim($row['sku']) : null,
                'price' => filled($row['price'] ?? null) ? $row['price'] : null,
                'discount_price' => filled($row['discount_price'] ?? null) ? $row['discount_price'] : null,
                'product_image_id' => filled($row['image_id'] ?? null) ? (int) $row['image_id'] : null,
                'is_active' => $row ? (bool) ($row['is_active'] ?? false) : true,
            ])->save();

            // Like the product form: only what the owner changed is applied, so orders
            // placed while the form was open are not undone
            $original = isset($row['stock_original']) && $row['stock_original'] !== '' ? (int) $row['stock_original'] : $variant->stock;
            $change = (int) ($row['stock'] ?? $original) - $original;
            if ($change !== 0) {
                $type = $change > 0 ? StockLogType::Add : StockLogType::Remove;
                $this->stock->adjust($product, $change, $type, $note, $admin, variant: $variant);
            }

            $keep[] = $variant->id;
        }

        $product->variants()->whereNotIn('id', $keep)->get()->each(fn ($v) => $this->remove($product, $v, $admin));

        // Turning a variant on/off changes what can be sold
        $this->stock->syncFromVariants($product);
    }

    /** Back to one stock number: every variant is removed, options too */
    public function turnOff(Product $product, ?User $admin): void
    {
        $product->variants()->get()->each(fn ($v) => $this->remove($product, $v, $admin));
        $product->options()->delete();
        $product->update(['has_variants' => false, 'variant_stock_review' => false, 'stock' => 0]);
    }

    /**
     * Variants made by code (sample shop, demo data): every combination, the stock spread
     * evenly (the first ones get the rest).
     *
     * @param  array<string, list<string>>  $lists  e.g. ['Size' => ['M', 'L'], 'Color' => ['Red']]; empty lists are skipped
     */
    public function createFromLists(Product $product, array $lists, int $stock, string $note, ?User $admin = null): void
    {
        $options = self::parseOptions(collect($lists)->map(fn ($values, $name) => ['name' => $name, 'values' => implode(',', $values)])->values()->all());
        $combos = self::combinations($options);
        $count = max(count($combos), 1);

        $rows = collect($combos)->map(fn ($combo, $i) => [
            'key' => self::key($combo),
            'stock' => intdiv($stock, $count) + ($i < $stock % $count ? 1 : 0),
            'stock_original' => 0,
            'is_active' => true,
        ])->all();

        $this->save($product, $options, $rows, $admin, $note);
    }

    /**
     * What the product form's script starts with.
     *
     * @return array{enabled: bool, options: list<array{name: string, values: string}>, rows: array<string, array>, review: bool}
     */
    public function formState(Product $product): array
    {
        $options = $product->exists
            ? $product->options()->with('values')->get()->map(fn ($o) => [
                'name' => $o->name,
                'values' => $o->values->pluck('value')->implode(', '),
            ])->all()
            : [];

        $rows = $product->exists
            ? $product->variants()->get()->mapWithKeys(fn (ProductVariant $v) => [$v->option_key => [
                'price' => $v->price,
                'discount_price' => $v->discount_price,
                'stock' => $v->stock,
                'stock_original' => $v->stock,
                'sku' => $v->sku,
                'image_id' => $v->product_image_id,
                'is_active' => $v->is_active,
            ]])->all()
            : [];

        return [
            'enabled' => (bool) $product->has_variants,
            'options' => $options ?: [['name' => 'Size', 'values' => '']],
            'rows' => $rows ?: (object) [],
            'review' => (bool) $product->variant_stock_review,
        ];
    }

    private function saveOptions(Product $product, array $options): void
    {
        $product->options()->delete();

        foreach ($options as $i => $option) {
            $saved = $product->options()->create(['name' => $option['name'], 'position' => $i]);
            foreach ($option['values'] as $j => $value) {
                $saved->values()->create(['value' => $value, 'position' => $j]);
            }
        }
    }

    private function remove(Product $product, ProductVariant $variant, ?User $admin): void
    {
        if ($variant->stock > 0) {
            $this->stock->adjust($product, -$variant->stock, StockLogType::Remove, 'Variant removed', $admin, variant: $variant);
        }

        OrderItem::where('variant_id', $variant->id)->exists() ? $variant->delete() : $variant->forceDelete();
    }
}
