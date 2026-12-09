<?php

namespace Database\Seeders;

use App\Enums\DeliveryZone;
use App\Enums\OfferTag;
use App\Enums\OrderStatus;
use App\Enums\StockLogType;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Notifications\Admin\NewOrderNotification;
use App\Services\Admin\OrderService;
use App\Services\Admin\ProductVariantService;
use App\Services\Admin\StockService;
use App\Services\PlaceholderImageService;
use App\Tenancy\CurrentStore;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Sample store data with generated SVG placeholder images.
 * Runs only in the local environment (see DatabaseSeeder). Safe to re-run: it skips if products exist.
 */
class DemoSeeder extends Seeder
{
    /** [category, [bg, fg]] */
    private const CATEGORIES = [
        ["Men's Fashion", ['#e3eeeb', '#31655b']],
        ["Women's Fashion", ['#f6e6df', '#b94f20']],
        ['Electronics', ['#e4e9f0', '#3b4f6b']],
        ['Home & Living', ['#efe9dc', '#7a6232']],
        ['Beauty', ['#f3e4ea', '#9c3d62']],
        ['Kids', ['#e6efdc', '#4f7a2c']],
    ];

    /** [name, category index, price, discount, stock, tag, sizes, colors] */
    private const PRODUCTS = [
        ['Cotton Panjabi', 0, 1850, 1490, 25, 'flash_sale', ['M', 'L', 'XL'], ['White', 'Navy']],
        ['Slim Fit Chino Pant', 0, 1450, null, 40, 'new_arrival', ['30', '32', '34'], ['Khaki', 'Black']],
        ['Casual Polo Shirt', 0, 950, 790, 3, 'best_seller', ['M', 'L', 'XL'], ['Sage', 'White']],
        ['Leather Belt', 0, 650, null, 30, null, [], ['Brown', 'Black']],
        ['Printed Three-Piece', 1, 2650, 2190, 18, 'flash_sale', ['S', 'M', 'L'], []],
        ['Linen Kurti', 1, 1350, null, 22, 'new_arrival', ['S', 'M', 'L'], ['Peach', 'Olive']],
        ['Soft Cotton Saree', 1, 3200, 2800, 10, 'featured', [], ['Teal', 'Maroon']],
        ['Everyday Tote Bag', 1, 890, null, 35, 'best_seller', [], ['Beige']],
        ['Wireless Earbuds', 2, 2490, 1990, 50, 'flash_sale', [], ['Black', 'White']],
        ['Smart Watch Lite', 2, 3990, null, 12, 'new_arrival', [], ['Black']],
        ['Power Bank 10000mAh', 2, 1650, 1390, 60, 'best_seller', [], []],
        ['Bluetooth Speaker', 2, 2200, null, 0, 'featured', [], ['Blue']],
        ['Ceramic Coffee Mug Set', 3, 990, 850, 28, 'new_arrival', [], []],
        ['Cotton Bed Sheet', 3, 1750, null, 15, 'best_seller', [], ['Grey', 'Sage']],
        ['Scented Candle', 3, 450, 380, 45, 'flash_sale', [], []],
        ['Wooden Wall Clock', 3, 1290, null, 9, 'featured', [], []],
        ['Aloe Vera Face Wash', 4, 420, null, 80, 'best_seller', [], []],
        ['Vitamin C Serum', 4, 990, 790, 33, 'flash_sale', [], []],
        ['Matte Lipstick', 4, 550, null, 40, 'new_arrival', [], ['Rose', 'Nude', 'Red']],
        ['Herbal Hair Oil', 4, 380, null, 50, null, [], []],
        ['Kids Cotton T-Shirt', 5, 450, 390, 70, 'new_arrival', ['2-3Y', '4-5Y', '6-7Y'], ['Yellow', 'Blue']],
        ['Building Blocks Set', 5, 1250, null, 20, 'featured', [], []],
        ['Kids School Bag', 5, 1150, 950, 4, 'best_seller', [], ['Red', 'Blue']],
        ['Soft Teddy Bear', 5, 750, null, 25, 'featured', [], []],
    ];

    private const BANNERS = [
        ['Winter Collection', 'Warm, soft and up to 30% off', 'Shop now', '/products?tag=new_arrival', ['#d7e9e4', '#82b7ab']],
        ['Flash Sale is Live', 'Big savings on top picks — today only', 'Grab the deal', '/products?tag=flash_sale', ['#fbe4d3', '#efa06e']],
        ['Free Gift Wrap', 'On every order this month', 'Explore', '/products', ['#efe9dc', '#cdb98a']],
    ];

    public function run(): void
    {
        if (! app(CurrentStore::class)->check()) {
            $this->command?->error('No store selected — run StoreSeeder first.');

            return;
        }

        if (Product::exists()) {
            $this->command?->warn('Products already exist — demo data skipped.');

            return;
        }

        $categories = collect(self::CATEGORIES)->map(function ($row, $i) {
            [$name, $colors] = $row;
            $slug = Str::slug($name);

            return Category::create([
                'name' => $name,
                'slug' => $slug,
                'image' => $this->svg("demo/categories/{$slug}.svg", 600, 600, $colors, $name, 'category'),
                'sort_order' => $i,
                'is_active' => true,
            ]);
        });

        foreach (self::PRODUCTS as $i => [$name, $cat, $price, $discount, $stock, $tag, $sizes, $colors]) {
            $slug = Str::slug($name);
            $palette = self::CATEGORIES[$cat][1];

            $product = Product::create([
                'category_id' => $categories[$cat]->id,
                'name' => $name,
                'slug' => $slug,
                'short_description' => "Comfortable, durable and great value — our customers love the {$name}.",
                'description' => "The {$name} is made with care and quality materials.\n\n• Carefully checked before shipping\n• Cash on Delivery available\n• 7-day easy return",
                'price' => $price,
                'discount_price' => $discount,
                'stock' => 0,
                'low_stock_threshold' => 5,
                'offer_tag' => $tag ? OfferTag::from($tag) : null,
                'is_active' => true,
            ]);

            foreach ([0, 1] as $n) {
                $product->images()->create([
                    'path' => $this->svg("demo/products/{$slug}-{$n}.svg", 800, 800, $palette, $name, $n ? 'alt' : 'product'),
                    'sort_order' => $n,
                ]);
            }

            // Sizes/colors become variants, the stock spread over them
            if ($sizes || $colors) {
                app(ProductVariantService::class)->createFromLists($product, ['Size' => $sizes, 'Color' => $colors], $stock, 'Opening stock (demo)');
            } else {
                app(StockService::class)->adjust($product, $stock, StockLogType::Add, 'Opening stock (demo)');
            }
        }

        foreach (self::BANNERS as $i => [$title, $subtitle, $button, $link, $colors]) {
            Banner::create([
                'title' => $title,
                'subtitle' => $subtitle,
                'button_text' => $button,
                'link' => $link,
                'image' => $this->svg('demo/banners/banner-'.($i + 1).'.svg', 1600, 600, $colors, '', 'banner'),
                'sort_order' => $i,
                'is_active' => true,
            ]);
        }

        $this->orders();
    }

    private const CUSTOMERS = [
        ['Rahim Uddin', 'Mirpur 10, Dhaka', 'inside_dhaka'], ['Nusrat Jahan', 'Dhanmondi, Dhaka', 'inside_dhaka'],
        ['Tanvir Ahmed', 'Agrabad, Chattogram', 'outside_dhaka'], ['Farzana Akter', 'Uttara, Dhaka', 'inside_dhaka'],
        ['Sakib Hasan', 'Zindabazar, Sylhet', 'outside_dhaka'], ['Mitu Rahman', 'Gulshan, Dhaka', 'inside_dhaka'],
        ['Arif Hossain', 'Shaheb Bazar, Rajshahi', 'outside_dhaka'], ['Sumaiya Islam', 'Mohammadpur, Dhaka', 'inside_dhaka'],
    ];

    /**
     * Sample orders over the last 14 days, made through the real stock and status services
     * so stock, stock logs and statuses stay consistent.
     */
    private function orders(): void
    {
        mt_srand(2026);
        $admin = app(CurrentStore::class)->get()->owners()->first();
        $stock = app(StockService::class);
        $orderService = app(OrderService::class);
        $products = Product::where('stock', '>', 8)->get();
        $today = CarbonImmutable::today();

        foreach (range(13, 0) as $daysAgo) {
            $count = $daysAgo === 0 ? 3 : mt_rand(0, 3);

            // Times in order within the day; today's orders are all in the past few hours
            $times = collect(range(1, $count))
                ->map(fn () => $daysAgo === 0
                    ? CarbonImmutable::now()->subMinutes(mt_rand(5, 240))
                    : $today->subDays($daysAgo)->setTime(mt_rand(9, 21), mt_rand(0, 59)))
                ->sort()
                ->values();

            foreach ($times as $placedAt) {
                [$name, $city, $zone] = self::CUSTOMERS[mt_rand(0, count(self::CUSTOMERS) - 1)];
                // Seeded shuffle (same demo every time) of products that still have stock for 2 more
                $picked = $products->filter(fn (Product $p) => $p->stock >= 2)->shuffle(mt_rand())->take(mt_rand(1, 3));
                if ($picked->isEmpty()) {
                    continue;
                }

                $lines = $picked->map(function (Product $p) {
                    // A variant product: one of its variants that has stock
                    $choices = $p->has_variants ? $p->variants()->where('stock', '>=', 2)->get() : collect();
                    $v = $choices->isEmpty() ? null : $choices[mt_rand(0, $choices->count() - 1)];
                    if ($p->has_variants && ! $v) {
                        return null;
                    }
                    $unit = $v ? $v->salePrice($p) : (float) ($p->discount_price ?? $p->price);
                    $qty = mt_rand(1, 2);

                    return compact('p', 'v', 'unit', 'qty');
                })->filter();
                if ($lines->isEmpty()) {
                    continue;
                }

                $subtotal = $lines->sum(fn ($l) => $l['unit'] * $l['qty']);
                $delivery = (float) config('shop.delivery_charge.'.$zone);

                $order = new Order([
                    'order_number' => 'ORD-'.$placedAt->format('ymd').'-'.mt_rand(10000, 99999),
                    'customer_name' => $name,
                    'phone' => '017'.mt_rand(10000000, 99999999),
                    'address' => 'House '.mt_rand(1, 99).', Road '.mt_rand(1, 20),
                    'city' => $city,
                    'delivery_zone' => DeliveryZone::from($zone),
                    'subtotal' => $subtotal,
                    'delivery_charge' => $delivery,
                    'total' => $subtotal + $delivery,
                    'payment_method' => 'cod',
                    'status' => OrderStatus::Pending,
                ]);
                $order->created_at = $order->updated_at = $placedAt;
                $order->save();

                foreach ($lines as $l) {
                    $order->items()->create([
                        'product_id' => $l['p']->id, 'variant_id' => $l['v']?->id, 'product_name' => $l['p']->name,
                        'variant' => $l['v']?->options, 'variant_name' => $l['v']?->label(), 'sku' => $l['v']?->sku,
                        'regular_price' => $l['v'] ? $l['v']->regularPrice($l['p']) : $l['p']->price,
                        'unit_price' => $l['unit'], 'quantity' => $l['qty'], 'line_total' => $l['unit'] * $l['qty'],
                    ]);
                    $stock->adjust($l['p'], -$l['qty'], StockLogType::Order, "Order {$order->order_number}", order: $order, variant: $l['v']);
                }
                $order->update(['stock_deducted_at' => $placedAt]);
                $order->stockLogs()->update(['created_at' => $placedAt, 'updated_at' => $placedAt]);

                // Older orders have moved further along
                $path = match (true) {
                    $daysAgo >= 4 && mt_rand(1, 10) === 1 => [OrderStatus::Cancelled],
                    $daysAgo >= 4 => [OrderStatus::Confirmed, OrderStatus::Shipped, OrderStatus::Delivered],
                    $daysAgo >= 2 => [OrderStatus::Confirmed, OrderStatus::Shipped],
                    $daysAgo === 1 => [OrderStatus::Confirmed],
                    default => [],
                };
                foreach ($path as $status) {
                    $orderService->changeStatus($order, $status, $admin);
                }

                if ($path === []) {
                    $admin->notify(new NewOrderNotification($order));
                }
            }
        }
    }

    /** Demo pictures go in the store's own folder: stores/{id}/demo/… */
    private function svg(string $path, int $w, int $h, array $colors, string $label, string $kind): string
    {
        $path = 'stores/'.app(CurrentStore::class)->id().'/'.$path;

        return app(PlaceholderImageService::class)->make($path, $w, $h, $colors, $label, $kind);
    }
}
