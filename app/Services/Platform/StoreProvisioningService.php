<?php

namespace App\Services\Platform;

use App\Enums\OfferTag;
use App\Enums\StockLogType;
use App\Enums\StoreRole;
use App\Enums\StoreStatus;
use App\Enums\StoreTheme;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Product;
use App\Models\Store;
use App\Models\User;
use App\Services\Admin\StockService;
use App\Services\PlaceholderImageService;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a new store: the store row, its owner, default settings, a 14-day trial
 * and a few sample products (marked is_sample) so the shop does not start empty.
 */
class StoreProvisioningService
{
    /** [name, colors] */
    private const CATEGORIES = [
        ['Clothing', ['#e3eeeb', '#31655b']],
        ['Accessories', ['#f6e6df', '#b94f20']],
        ['Home & Living', ['#efe9dc', '#7a6232']],
    ];

    /** [name, category index, price, discount, stock, tag, sizes, colors] */
    private const PRODUCTS = [
        ['Classic Cotton T-Shirt', 0, 650, 550, 40, 'flash_sale', ['M', 'L', 'XL'], ['White', 'Black']],
        ['Denim Jacket', 0, 2450, null, 15, 'new_arrival', ['M', 'L', 'XL'], []],
        ['Leather Wallet', 1, 890, 750, 25, 'best_seller', [], ['Brown', 'Black']],
        ['Everyday Backpack', 1, 1850, null, 12, 'featured', [], ['Black', 'Grey']],
        ['Ceramic Mug', 2, 450, null, 50, 'new_arrival', [], []],
        ['Cotton Cushion Cover', 2, 550, 450, 30, 'best_seller', [], []],
    ];

    public function __construct(
        private CurrentStore $current,
        private StockService $stock,
        private PlaceholderImageService $placeholders,
    ) {}

    public function create(User $owner, string $name, string $subdomain): Store
    {
        return DB::transaction(function () use ($owner, $name, $subdomain) {
            $store = Store::create([
                'name' => $name,
                'subdomain' => Str::lower($subdomain),
                'status' => StoreStatus::Trial,
                'trial_ends_at' => now()->addDays(config('lavirax.trial_days')),
                'settings' => [
                    'email' => $owner->email,
                    'delivery_inside_dhaka' => config('shop.delivery_charge.inside_dhaka'),
                    'delivery_outside_dhaka' => config('shop.delivery_charge.outside_dhaka'),
                    'theme' => StoreTheme::Sage->value,
                ],
            ]);
            $store->users()->attach($owner->id, ['role' => StoreRole::Owner->value]);

            $this->current->run($store, fn () => $this->addSampleData($store));

            return $store;
        });
    }

    private function addSampleData(Store $store): void
    {
        $folder = "stores/{$store->id}/sample";

        $categories = collect(self::CATEGORIES)->map(fn ($row, $i) => Category::create([
            'name' => $row[0],
            'slug' => Str::slug($row[0]),
            'image' => $this->placeholders->make("{$folder}/category-{$i}.svg", 600, 600, $row[1], $row[0], 'category'),
            'sort_order' => $i,
            'is_sample' => true,
        ]));

        foreach (self::PRODUCTS as $i => [$name, $cat, $price, $discount, $stock, $tag, $sizes, $colors]) {
            $product = Product::create([
                'category_id' => $categories[$cat]->id,
                'name' => $name,
                'slug' => Str::slug($name),
                'short_description' => 'This is a sample product. Edit it or remove all sample data from the dashboard.',
                'description' => "A sample product so you can see how your shop looks.\n\nGo to Admin → Products to edit it, or remove all sample data from the dashboard in one click.",
                'price' => $price,
                'discount_price' => $discount,
                'low_stock_threshold' => 5,
                'offer_tag' => OfferTag::from($tag),
                'variants' => array_filter(['sizes' => $sizes, 'colors' => $colors]) ?: null,
                'is_sample' => true,
            ]);

            $product->images()->create([
                'path' => $this->placeholders->make("{$folder}/product-{$i}.svg", 800, 800, self::CATEGORIES[$cat][1], $name),
                'sort_order' => 0,
            ]);

            $this->stock->adjust($product, $stock, StockLogType::Add, 'Opening stock (sample)');
        }

        Banner::create([
            'title' => "Welcome to {$store->name}",
            'subtitle' => 'Sample banner — change it from Admin → Banners',
            'button_text' => 'Shop now',
            'link' => '/products',
            'image' => $this->placeholders->make("{$folder}/banner.svg", 1600, 600, ['#d7e9e4', '#82b7ab'], '', 'banner'),
            'is_sample' => true,
        ]);
    }
}
