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
use App\Services\Admin\StockService;
use App\Tenancy\CurrentStore;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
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
                'stock' => $stock,
                'low_stock_threshold' => 5,
                'offer_tag' => $tag ? OfferTag::from($tag) : null,
                'variants' => array_filter(['sizes' => $sizes, 'colors' => $colors]) ?: null,
                'is_active' => true,
            ]);

            if ($stock > 0) {
                $product->stockLogs()->create([
                    'type' => StockLogType::Add, 'quantity' => $stock, 'stock_after' => $stock, 'note' => 'Opening stock (demo)',
                ]);
            }

            foreach ([0, 1] as $n) {
                $product->images()->create([
                    'path' => $this->svg("demo/products/{$slug}-{$n}.svg", 800, 800, $palette, $name, $n ? 'alt' : 'product'),
                    'sort_order' => $n,
                ]);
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
                $picked = $products->random(mt_rand(1, 3));

                $lines = $picked->map(function (Product $p) {
                    $variant = array_filter([
                        'size' => $p->variants['sizes'][0] ?? null,
                        'color' => $p->variants['colors'][0] ?? null,
                    ]);
                    $unit = (float) ($p->discount_price ?? $p->price);
                    $qty = mt_rand(1, 2);

                    return compact('p', 'variant', 'unit', 'qty');
                });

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
                        'product_id' => $l['p']->id, 'product_name' => $l['p']->name, 'variant' => $l['variant'] ?: null,
                        'unit_price' => $l['unit'], 'quantity' => $l['qty'], 'line_total' => $l['unit'] * $l['qty'],
                    ]);
                    $stock->adjust($l['p'], -$l['qty'], StockLogType::Order, "Order {$order->order_number}", order: $order);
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

    /** Writes a soft placeholder SVG to the public disk and returns its path */
    private function svg(string $path, int $w, int $h, array $colors, string $label, string $kind): string
    {
        [$bg, $fg] = $colors;
        $initials = e(collect(explode(' ', $label))->filter(fn ($w) => ctype_alpha($w[0] ?? ''))->take(2)->map(fn ($w) => strtoupper($w[0]))->implode(''));

        $body = match ($kind) {
            'banner' => <<<SVG
                <rect width="{$w}" height="{$h}" fill="{$bg}"/>
                <circle cx="1250" cy="300" r="260" fill="{$fg}" opacity=".35"/>
                <circle cx="1450" cy="120" r="140" fill="{$fg}" opacity=".25"/>
                <circle cx="1050" cy="520" r="120" fill="#ffffff" opacity=".35"/>
                SVG,
            'alt' => <<<SVG
                <rect width="{$w}" height="{$h}" fill="{$bg}"/>
                <rect x="160" y="160" width="480" height="480" rx="120" fill="{$fg}" opacity=".18"/>
                <text x="50%" y="52%" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="180" font-weight="700" fill="{$fg}" opacity=".8">{$initials}</text>
                SVG,
            default => <<<SVG
                <rect width="{$w}" height="{$h}" fill="{$bg}"/>
                <circle cx="{$this->half($w)}" cy="{$this->half($h)}" r="{$this->pct($w, 26)}" fill="{$fg}" opacity=".16"/>
                <text x="50%" y="52%" text-anchor="middle" dominant-baseline="middle" font-family="sans-serif" font-size="{$this->pct($w, 17)}" font-weight="700" fill="{$fg}">{$initials}</text>
                SVG,
        };

        Storage::disk('public')->put($path, "<svg xmlns=\"http://www.w3.org/2000/svg\" width=\"{$w}\" height=\"{$h}\" viewBox=\"0 0 {$w} {$h}\">{$body}</svg>");

        return $path;
    }

    private function half(int $v): int
    {
        return intdiv($v, 2);
    }

    private function pct(int $v, int $p): int
    {
        return intdiv($v * $p, 100);
    }
}
