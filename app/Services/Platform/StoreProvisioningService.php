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
use App\Services\Admin\ProductVariantService;
use App\Services\Admin\StockService;
use App\Tenancy\CurrentStore;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Opens a new store: the store row, its owner, default settings, a 14-day trial
 * and sample categories/products (marked is_sample) so the shop does not start empty.
 *
 * The sample pictures are shared by every store: storage/app/public/sample/
 * (category-1…5.webp, product-01…15.webp, banner.webp). Nothing is copied per store,
 * and ImageService never deletes them. Swap a file to change it for all new and existing shops.
 */
class StoreProvisioningService
{
    /** Shared sample pictures, relative to the public disk */
    public const SAMPLE_FOLDER = 'sample';

    /** Category names; picture: sample/category-{n}.webp (n = position, from 1) */
    private const CATEGORIES = ['Clothing', 'Accessories', 'Home & Living', 'Beauty & Care', 'Gadgets'];

    /**
     * [name, category index, price, discount, stock, tag, sizes, colors];
     * picture: sample/product-{nn}.webp (nn = position, 01…15)
     */
    private const PRODUCTS = [
        ['Classic Cotton T-Shirt', 0, 650, 550, 40, 'flash_sale', ['M', 'L', 'XL'], ['White', 'Black']],
        ['Denim Jacket', 0, 2450, null, 15, 'new_arrival', ['M', 'L', 'XL'], []],
        ['Cotton Panjabi', 0, 1650, 1450, 20, 'best_seller', ['M', 'L', 'XL'], ['White', 'Sky Blue']],
        ['Leather Wallet', 1, 890, 750, 25, 'best_seller', [], ['Brown', 'Black']],
        ['Everyday Backpack', 1, 1850, null, 12, 'featured', [], ['Black', 'Grey']],
        ['Classic Wrist Watch', 1, 2200, 1990, 10, 'flash_sale', [], ['Silver', 'Black']],
        ['Ceramic Mug', 2, 450, null, 50, 'new_arrival', [], []],
        ['Cotton Cushion Cover', 2, 550, 450, 30, 'best_seller', [], []],
        ['Scented Candle', 2, 380, null, 35, 'featured', [], []],
        ['Herbal Face Wash', 3, 320, 280, 45, 'flash_sale', [], []],
        ['Aloe Vera Gel', 3, 290, null, 40, 'new_arrival', [], []],
        ['Coconut Hair Oil', 3, 260, null, 60, 'best_seller', [], []],
        ['Wireless Earbuds', 4, 1990, 1690, 18, 'featured', [], ['Black', 'White']],
        ['Power Bank 10000mAh', 4, 1450, null, 22, 'new_arrival', [], []],
        ['Phone Stand', 4, 350, 299, 50, 'flash_sale', [], []],
    ];

    public function __construct(
        private CurrentStore $current,
        private StockService $stock,
        private ProductVariantService $variants,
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
        $folder = self::SAMPLE_FOLDER;

        $categories = collect(self::CATEGORIES)->map(fn ($name, $i) => Category::create([
            'name' => $name,
            'slug' => Str::slug($name),
            'image' => "{$folder}/category-".($i + 1).'.webp',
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
                'is_sample' => true,
            ]);

            $product->images()->create([
                'path' => sprintf('%s/product-%02d.webp', $folder, $i + 1),
                'sort_order' => 0,
            ]);

            if ($sizes || $colors) {
                $this->variants->createFromLists($product, ['Size' => $sizes, 'Color' => $colors], $stock, 'Opening stock (sample)');
            } else {
                $this->stock->adjust($product, $stock, StockLogType::Add, 'Opening stock (sample)');
            }
        }

        Banner::create([
            'title' => "Welcome to {$store->name}",
            'subtitle' => 'Sample banner — change it from Admin → Banners',
            'button_text' => 'Shop now',
            'link' => '/products',
            'image' => "{$folder}/banner.webp",
            'is_sample' => true,
        ]);
    }
}
