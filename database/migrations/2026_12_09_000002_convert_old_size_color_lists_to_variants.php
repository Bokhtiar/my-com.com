<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Old products kept sizes/colors as a plain list (products.variants) with one stock number.
 * Each such product becomes a variant product:
 *  - options "Size" and "Color", one variant per combination;
 *  - all of its stock goes to the first variant (logged), and the product is marked
 *    variant_stock_review so the owner splits the stock (admin shows a notice);
 *  - order items and cart lines with a size/color get the matching variant, so a cancel
 *    puts stock back on the right variant; a cart line that matches nothing is dropped.
 * Then the old column is dropped. Raw queries on purpose: no store scope, no model events.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', fn (Blueprint $t) => $t->boolean('variant_stock_review')->default(false)->after('has_variants'));

        $now = now();
        $converted = []; // product id => [option_key => variant id]

        DB::table('products')->where('has_variants', false)->whereNotNull('variants')->orderBy('id')
            ->each(function ($product) use ($now, &$converted) {
                $lists = json_decode((string) $product->variants, true) ?: [];
                $options = array_values(array_filter([
                    ['name' => 'Size', 'values' => array_values($lists['sizes'] ?? [])],
                    ['name' => 'Color', 'values' => array_values($lists['colors'] ?? [])],
                ], fn ($o) => $o['values']));

                if (! $options) {
                    return;
                }

                foreach ($options as $i => $option) {
                    $optionId = DB::table('product_options')->insertGetId([
                        'store_id' => $product->store_id, 'product_id' => $product->id, 'name' => $option['name'],
                        'position' => $i, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    foreach ($option['values'] as $j => $value) {
                        DB::table('product_option_values')->insert([
                            'product_option_id' => $optionId, 'value' => $value, 'position' => $j, 'created_at' => $now, 'updated_at' => $now,
                        ]);
                    }
                }

                $combos = [[]];
                foreach ($options as $option) {
                    $combos = array_merge(...array_map(
                        fn ($combo) => array_map(fn ($v) => $combo + [$option['name'] => $v], $option['values']),
                        $combos,
                    ));
                }

                foreach ($combos as $position => $combo) {
                    $stock = $position === 0 ? (int) $product->stock : 0;
                    $key = $this->key($combo);
                    $variantId = DB::table('product_variants')->insertGetId([
                        'store_id' => $product->store_id, 'product_id' => $product->id,
                        'options' => json_encode($combo, JSON_UNESCAPED_UNICODE), 'option_key' => $key,
                        'stock' => $stock, 'is_active' => true, 'position' => $position,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                    $converted[$product->id][$key] = $variantId;

                    if ($stock > 0) {
                        $log = ['store_id' => $product->store_id, 'product_id' => $product->id, 'created_at' => $now, 'updated_at' => $now];
                        DB::table('stock_logs')->insert($log + [
                            'type' => 'remove', 'quantity' => -$stock, 'stock_after' => 0, 'note' => 'Moved to variants',
                        ]);
                        DB::table('stock_logs')->insert($log + [
                            'variant_id' => $variantId, 'variant_name' => implode(' / ', $combo),
                            'type' => 'add', 'quantity' => $stock, 'stock_after' => $stock, 'note' => 'From the old size/color list',
                        ]);
                    }
                }

                DB::table('products')->where('id', $product->id)->update([
                    'has_variants' => true,
                    'variant_stock_review' => count($combos) > 1,
                ]);
            });

        $this->linkOrderItems($converted);
        $this->convertCarts($converted);

        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('variants'));
    }

    public function down(): void
    {
        // The variants stay; only the columns come back (the old lists are not rebuilt)
        Schema::table('products', function (Blueprint $t) {
            $t->json('variants')->nullable()->after('offer_tag');
            $t->dropColumn('variant_stock_review');
        });
    }

    /** "size:m|color:red", same as ProductVariantService::key() */
    private function key(array $combo): string
    {
        return implode('|', array_map(fn ($name, $value) => mb_strtolower($name).':'.mb_strtolower($value), array_keys($combo), $combo));
    }

    /** {"size": "M", "color": "Red"} of an old order item or cart line → variant id */
    private function match(array $variants, ?string $size, ?string $color): ?int
    {
        $combo = array_filter(['Size' => $size, 'Color' => $color], fn ($v) => $v !== null && $v !== '');

        return $combo ? ($variants[$this->key($combo)] ?? null) : null;
    }

    private function linkOrderItems(array $converted): void
    {
        if (! $converted) {
            return;
        }

        DB::table('order_items')->whereIn('product_id', array_keys($converted))->whereNull('variant_id')->orderBy('id')
            ->each(function ($item) use ($converted) {
                $old = json_decode((string) $item->variant, true) ?: [];
                $variantId = $this->match($converted[$item->product_id], $old['size'] ?? null, $old['color'] ?? null);

                if ($variantId) {
                    DB::table('order_items')->where('id', $item->id)->update([
                        'variant_id' => $variantId,
                        'variant_name' => implode(' / ', array_filter([$old['size'] ?? null, $old['color'] ?? null])),
                    ]);
                }
            });
    }

    /** Cart lines {product_id, size, color, quantity} → {product_id, variant_id, quantity} */
    private function convertCarts(array $converted): void
    {
        DB::table('carts')->orderBy('id')->each(function ($cart) use ($converted) {
            $items = [];
            foreach (json_decode((string) $cart->items, true) ?: [] as $line) {
                $productId = (int) ($line['product_id'] ?? 0);
                $variantId = isset($converted[$productId])
                    ? $this->match($converted[$productId], $line['size'] ?? null, $line['color'] ?? null)
                    : null;

                if (isset($converted[$productId]) && ! $variantId) {
                    continue; // no matching variant: the customer chooses again
                }

                $key = $productId.'-'.($variantId ?? 0);
                $quantity = (int) ($line['quantity'] ?? 1) + ($items[$key]['quantity'] ?? 0);
                $items[$key] = ['product_id' => $productId, 'variant_id' => $variantId, 'quantity' => min(20, $quantity)];
            }

            DB::table('carts')->where('id', $cart->id)->update(['items' => json_encode($items)]);
        });
    }
};
